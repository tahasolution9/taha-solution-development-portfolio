from django.urls import path

from . import views

app_name = "billing"

urlpatterns = [
    path("", views.DashboardView.as_view(), name="dashboard"),
    path("clients/", views.ClientListView.as_view(), name="client-list"),
    path("clients/new/", views.ClientCreateView.as_view(), name="client-create"),
    path("clients/<int:pk>/edit/", views.ClientUpdateView.as_view(),
         name="client-update"),
    path("invoices/", views.InvoiceListView.as_view(), name="invoice-list"),
    path("invoices/new/", views.InvoiceCreateView.as_view(),
         name="invoice-create"),
    path("invoices/<int:pk>/preview/", views.InvoicePreviewView.as_view(),
         name="invoice-preview"),
    path("invoices/<int:pk>/pay/", views.RecordPaymentView.as_view(),
         name="record-payment"),
    path("invoices/<int:pk>/send/", views.MarkSentView.as_view(),
         name="invoice-send"),
    path("invoices/<int:pk>/remind/", views.SendReminderView.as_view(),
         name="send-reminder"),
    path("recurring/", views.RecurringListView.as_view(), name="recurring-list"),
    path("recurring/<int:pk>/generate/", views.GenerateRecurringView.as_view(),
         name="recurring-generate"),
    path("expenses/", views.ExpenseListView.as_view(), name="expense-list"),
    path("expenses/new/", views.ExpenseCreateView.as_view(),
         name="expense-create"),
    path("reports/", views.ReportView.as_view(), name="reports"),
    path("reminders/", views.ReminderListView.as_view(), name="reminders"),
]
