from django.urls import path

from . import views

urlpatterns = [
    path("restaurants/", views.restaurant_list, name="restaurant-list"),
    path("restaurants/<int:pk>/", views.restaurant_detail, name="restaurant-detail"),
    path("restaurants/<int:pk>/favourite/", views.toggle_favourite, name="toggle-favourite"),
    path("promos/validate/", views.validate_promo, name="validate-promo"),
    path("orders/", views.place_order, name="place-order"),
    path("orders/<int:pk>/tracking/", views.order_tracking, name="order-tracking"),
    path("orders/<int:pk>/advance/", views.advance_order, name="advance-order"),
    path("orders/<int:pk>/reorder/", views.reorder, name="reorder"),
    path("orders/<int:pk>/review/", views.review_order, name="review-order"),
    path("addresses/", views.addresses, name="addresses"),
    path("wallet/topup/", views.wallet_topup, name="wallet-topup"),
    path("rider/orders/", views.rider_orders, name="rider-orders"),
    path("admin/analytics/", views.admin_analytics, name="admin-analytics"),
    path("admin/menu-items/<int:pk>/toggle/", views.admin_toggle_menu_item, name="admin-toggle-item"),
]
