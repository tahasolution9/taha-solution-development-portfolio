# InvoiceFlow — SaaS Invoicing & Billing (Django sample)

Fictional sample project by Taha Solutions, built to demonstrate Django
development. All clients, invoices and figures are invented demo data —
this is not a real product and makes no results claims.

**Interactive demo:** `docs/demos/invoiceflow-django/index.html` in this
repository (open it in a browser, or via the portfolio site). The demo runs
entirely client-side and persists to `localStorage`; the Django code below
is the representative backend for the same feature set.

**Stack:** Django, ORM with `DecimalField` money handling, class-based
views with `LoginRequiredMixin`, URLconf with named routes, forms &
validation, print-friendly invoice template (browser Print → PDF).

**Features (12):**

1. Dashboard KPIs — outstanding balance, paid this month, overdue count,
   active clients
2. Clients list with add/edit form and validation (name + valid email)
3. Invoices list with search and status filter (draft/sent/paid/overdue)
4. Create invoice with dynamic line items (add/remove rows, qty × rate)
5. Selectable tax % with live subtotal / tax / total calculation
6. PDF-style printable invoice preview (`window.print()`)
7. Payment recording — full or partial, with per-invoice payment history
8. Recurring invoices — schedule (weekly/monthly/quarterly), list, and
   generate the next occurrence
9. Expenses tracker with per-category totals
10. Reports — monthly invoiced vs paid bar chart and top clients
11. Payment reminders — overdue list and a reminder-sent log
12. Roles & settings — Admin / Accountant / Viewer role switcher controlling
    what is editable, plus a business settings form

**File map:**

```
projects/invoiceflow-django/
├── README.md
├── invoiceflow/
│   └── __init__.py          # project package (settings/urls omitted in sample)
└── billing/
    ├── __init__.py
    ├── models.py            # Client, Invoice, LineItem, Payment,
    │                        # RecurringInvoice, Expense, ReminderLog
    ├── views.py             # class-based views, LoginRequiredMixin,
    │                        # owner-scoped querysets, KPI/report aggregation
    └── urls.py              # named routes under app_name = "billing"
docs/demos/invoiceflow-django/index.html   # interactive client-side demo
```

**Run notes (backend):** this is a representative code sample, not a full
runnable project — drop the `billing` app into a Django project, add it to
`INSTALLED_APPS`, include `billing.urls` in the root URLconf, run
`python manage.py makemigrations billing && python manage.py migrate`, and
provide the `billing/*.html` templates named in the views. Money is handled
with `Decimal` end to end; invoice status (paid/overdue) is derived from
payments and the due date in `Invoice.refresh_status()`.
