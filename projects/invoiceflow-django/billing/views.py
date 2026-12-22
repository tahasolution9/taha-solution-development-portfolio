"""InvoiceFlow views (sample): dashboard KPIs, CRUD, payments, reports.

Class-based views behind LoginRequiredMixin; every queryset is scoped to
the signed-in user so one business never sees another's billing data.
"""
import calendar
from datetime import date, timedelta
from decimal import Decimal, InvalidOperation

from django.contrib.auth.mixins import LoginRequiredMixin
from django.db.models import Q, Sum
from django.http import JsonResponse
from django.shortcuts import get_object_or_404, redirect
from django.urls import reverse_lazy
from django.utils import timezone
from django.views import View
from django.views.generic import CreateView, ListView, TemplateView, UpdateView

from .models import (
    Client, Expense, Invoice, LineItem, Payment, RecurringInvoice, ReminderLog,
)


def _own_invoices(user):
    return Invoice.objects.filter(client__owner=user).select_related("client")


class DashboardView(LoginRequiredMixin, TemplateView):
    template_name = "billing/dashboard.html"

    def get_context_data(self, **kwargs):
        ctx = super().get_context_data(**kwargs)
        today = timezone.localdate()
        invoices = _own_invoices(self.request.user)
        open_invoices = invoices.filter(
            status__in=[Invoice.Status.SENT, Invoice.Status.OVERDUE])
        ctx.update(
            outstanding=sum((inv.balance_due for inv in open_invoices),
                            Decimal("0")),
            paid_this_month=Payment.objects.filter(
                invoice__client__owner=self.request.user,
                paid_on__year=today.year, paid_on__month=today.month,
            ).aggregate(total=Sum("amount"))["total"] or Decimal("0"),
            overdue_count=invoices.filter(status=Invoice.Status.OVERDUE).count(),
            active_clients=Client.objects.filter(
                owner=self.request.user, is_active=True).count(),
            recent_invoices=invoices[:5],
        )
        return ctx


class ClientListView(LoginRequiredMixin, ListView):
    model = Client
    template_name = "billing/client_list.html"
    context_object_name = "clients"

    def get_queryset(self):
        return Client.objects.filter(owner=self.request.user)


class ClientCreateView(LoginRequiredMixin, CreateView):
    model = Client
    fields = ["name", "email", "company", "phone"]
    template_name = "billing/client_form.html"
    success_url = reverse_lazy("billing:client-list")

    def form_valid(self, form):
        form.instance.owner = self.request.user
        return super().form_valid(form)


class ClientUpdateView(LoginRequiredMixin, UpdateView):
    model = Client
    fields = ["name", "email", "company", "phone", "is_active"]
    template_name = "billing/client_form.html"
    success_url = reverse_lazy("billing:client-list")

    def get_queryset(self):
        return Client.objects.filter(owner=self.request.user)


class InvoiceListView(LoginRequiredMixin, ListView):
    model = Invoice
    template_name = "billing/invoice_list.html"
    context_object_name = "invoices"
    paginate_by = 25

    def get_queryset(self):
        qs = _own_invoices(self.request.user)
        if query := self.request.GET.get("q", "").strip():
            qs = qs.filter(Q(number__icontains=query)
                           | Q(client__name__icontains=query))
        if status := self.request.GET.get("status"):
            qs = qs.filter(status=status)
        return qs


class InvoiceCreateView(LoginRequiredMixin, CreateView):
    """Creates the invoice plus its dynamic line items from parallel lists."""
    model = Invoice
    fields = ["client", "issue_date", "due_date", "tax_rate", "status"]
    template_name = "billing/invoice_form.html"

    def get_form(self, form_class=None):
        form = super().get_form(form_class)
        form.fields["client"].queryset = Client.objects.filter(
            owner=self.request.user, is_active=True)
        return form

    def form_valid(self, form):
        descriptions = self.request.POST.getlist("description")
        quantities = self.request.POST.getlist("quantity")
        rates = self.request.POST.getlist("rate")
        items = []
        for desc, qty, rate in zip(descriptions, quantities, rates):
            if not desc.strip():
                continue
            try:
                items.append((desc.strip(), Decimal(qty), Decimal(rate)))
            except InvalidOperation:
                form.add_error(None, "Quantities and rates must be numbers.")
                return self.form_invalid(form)
        if not items:
            form.add_error(None, "Add at least one line item.")
            return self.form_invalid(form)
        last = Invoice.objects.order_by("-id").first()
        form.instance.number = f"INV-{1001 + (last.id if last else 0)}"
        response = super().form_valid(form)
        LineItem.objects.bulk_create([
            LineItem(invoice=self.object, description=desc, quantity=qty,
                     rate=rate, position=i)
            for i, (desc, qty, rate) in enumerate(items)
        ])
        return response

    def get_success_url(self):
        return reverse_lazy("billing:invoice-preview", args=[self.object.pk])


class InvoicePreviewView(LoginRequiredMixin, TemplateView):
    """Print-friendly invoice page; the browser's Print dialog saves the PDF."""
    template_name = "billing/invoice_preview.html"

    def get_context_data(self, **kwargs):
        ctx = super().get_context_data(**kwargs)
        ctx["invoice"] = get_object_or_404(
            _own_invoices(self.request.user), pk=self.kwargs["pk"])
        return ctx


class RecordPaymentView(LoginRequiredMixin, View):
    """Record a full or partial payment, then refresh the invoice status."""

    def post(self, request, pk):
        invoice = get_object_or_404(_own_invoices(request.user), pk=pk)
        try:
            amount = Decimal(request.POST.get("amount", ""))
        except InvalidOperation:
            return JsonResponse({"error": "Invalid amount."}, status=422)
        if amount <= 0 or amount > invoice.balance_due:
            return JsonResponse(
                {"error": "Amount must be between 0 and the balance due."},
                status=422)
        Payment.objects.create(
            invoice=invoice, amount=amount,
            method=request.POST.get("method", Payment.Method.BANK),
            paid_on=request.POST.get("paid_on") or timezone.localdate())
        invoice.refresh_status()
        return JsonResponse({"status": invoice.status,
                             "balance_due": str(invoice.balance_due)})


class MarkSentView(LoginRequiredMixin, View):
    def post(self, request, pk):
        invoice = get_object_or_404(_own_invoices(request.user), pk=pk)
        if invoice.status == Invoice.Status.DRAFT:
            invoice.status = Invoice.Status.SENT
            invoice.save(update_fields=["status", "updated_at"])
            invoice.refresh_status()
        return redirect("billing:invoice-list")


class RecurringListView(LoginRequiredMixin, ListView):
    model = RecurringInvoice
    template_name = "billing/recurring_list.html"
    context_object_name = "schedules"

    def get_queryset(self):
        return RecurringInvoice.objects.filter(
            client__owner=self.request.user, is_active=True)


class GenerateRecurringView(LoginRequiredMixin, View):
    """Generate the next occurrence as a sent invoice and advance the schedule."""

    def post(self, request, pk):
        schedule = get_object_or_404(
            RecurringInvoice, pk=pk, client__owner=request.user)
        last = Invoice.objects.order_by("-id").first()
        invoice = Invoice.objects.create(
            client=schedule.client,
            number=f"INV-{1001 + (last.id if last else 0)}",
            status=Invoice.Status.SENT,
            issue_date=schedule.next_issue_date,
            due_date=schedule.next_issue_date + timedelta(days=14),
            tax_rate=schedule.tax_rate)
        LineItem.objects.create(
            invoice=invoice, description=schedule.description,
            quantity=Decimal("1"), rate=schedule.amount)
        schedule.next_issue_date = _advance(
            schedule.next_issue_date, schedule.frequency)
        schedule.save(update_fields=["next_issue_date"])
        return redirect("billing:invoice-preview", pk=invoice.pk)


def _advance(day, frequency):
    if frequency == RecurringInvoice.Frequency.WEEKLY:
        return day + timedelta(days=7)
    months = 3 if frequency == RecurringInvoice.Frequency.QUARTERLY else 1
    month = day.month - 1 + months
    year, month = day.year + month // 12, month % 12 + 1
    return date(year, month, min(day.day, calendar.monthrange(year, month)[1]))


class ExpenseListView(LoginRequiredMixin, ListView):
    model = Expense
    template_name = "billing/expense_list.html"
    context_object_name = "expenses"

    def get_queryset(self):
        return Expense.objects.filter(owner=self.request.user)

    def get_context_data(self, **kwargs):
        ctx = super().get_context_data(**kwargs)
        ctx["category_totals"] = (
            self.get_queryset().values("category")
            .annotate(total=Sum("amount")).order_by("-total"))
        return ctx


class ExpenseCreateView(LoginRequiredMixin, CreateView):
    model = Expense
    fields = ["description", "amount", "category", "spent_on"]
    template_name = "billing/expense_form.html"
    success_url = reverse_lazy("billing:expense-list")

    def form_valid(self, form):
        form.instance.owner = self.request.user
        return super().form_valid(form)


class ReportView(LoginRequiredMixin, TemplateView):
    """Monthly invoiced vs paid for the last six months, plus top clients."""
    template_name = "billing/reports.html"

    def get_context_data(self, **kwargs):
        ctx = super().get_context_data(**kwargs)
        today = timezone.localdate()
        months = []
        for back in range(5, -1, -1):
            month = today.month - 1 - back
            year, month = today.year + month // 12, month % 12 + 1
            invoiced = sum(
                (inv.total for inv in _own_invoices(self.request.user).filter(
                    issue_date__year=year, issue_date__month=month)
                 .exclude(status=Invoice.Status.DRAFT)), Decimal("0"))
            paid = Payment.objects.filter(
                invoice__client__owner=self.request.user,
                paid_on__year=year, paid_on__month=month,
            ).aggregate(total=Sum("amount"))["total"] or Decimal("0")
            months.append({"label": calendar.month_abbr[month],
                           "invoiced": invoiced, "paid": paid})
        ctx["months"] = months
        ctx["top_clients"] = (
            Client.objects.filter(owner=self.request.user)
            .annotate(invoiced=Sum("invoices__line_items__rate"))
            .order_by("-invoiced")[:5])
        return ctx


class ReminderListView(LoginRequiredMixin, TemplateView):
    template_name = "billing/reminders.html"

    def get_context_data(self, **kwargs):
        ctx = super().get_context_data(**kwargs)
        ctx["overdue"] = _own_invoices(self.request.user).filter(
            status=Invoice.Status.OVERDUE)
        ctx["log"] = ReminderLog.objects.filter(
            invoice__client__owner=self.request.user)[:20]
        return ctx


class SendReminderView(LoginRequiredMixin, View):
    """Log a reminder for an overdue invoice (email sending hooks in here)."""

    def post(self, request, pk):
        invoice = get_object_or_404(_own_invoices(request.user), pk=pk)
        ReminderLog.objects.create(invoice=invoice, sent_by=request.user)
        return JsonResponse({"ok": True, "invoice": invoice.number})
