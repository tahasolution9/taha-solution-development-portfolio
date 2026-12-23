"""FoodDash sample API views (JSON). Fictional demo — no real payments."""
import json
from datetime import timedelta

from django.contrib.auth.decorators import login_required
from django.db import transaction
from django.db.models import Avg, Count, Q, Sum
from django.http import JsonResponse
from django.shortcuts import get_object_or_404
from django.utils import timezone
from django.views.decorators.http import require_POST

from .models import (AddOn, Address, Favourite, MenuItem, Order, OrderItem, PromoCode,
                     Restaurant, Review, Wallet, WalletTransaction)


def body(request):
    return json.loads(request.body or "{}")


def restaurant_list(request):
    """Search + cuisine filter + sort (features 1-2)."""
    qs = Restaurant.objects.all()
    q = request.GET.get("q", "")
    if q:
        qs = qs.filter(Q(name__icontains=q) | Q(cuisine__icontains=q)
                       | Q(menu_items__name__icontains=q)).distinct()
    if request.GET.get("cuisine"):
        qs = qs.filter(cuisine=request.GET["cuisine"])
    if request.GET.get("open") == "1":
        qs = qs.filter(is_open=True)
    sort = {"rating": "-rating", "fast": "eta_minutes",
            "fee": "delivery_fee", "min": "min_order"}.get(request.GET.get("sort"), "-rating")
    return JsonResponse({"restaurants": list(qs.order_by(sort).values())})


def restaurant_detail(request, pk):
    """Restaurant detail + menu with variants/add-ons (features 3-4)."""
    r = get_object_or_404(Restaurant, pk=pk)
    menu = [{"id": m.id, "name": m.name, "price": m.price, "available": m.is_available,
             "variants": list(m.variants.values("id", "name", "price_delta"))}
            for m in r.menu_items.all()]
    return JsonResponse({"restaurant": r.name, "rating": str(r.rating), "menu": menu})


@login_required
@require_POST
def toggle_favourite(request, pk):
    fav, created = Favourite.objects.get_or_create(user=request.user, restaurant_id=pk)
    if not created:
        fav.delete()
    return JsonResponse({"favourite": created})


def validate_promo(request):
    """FOOD20 = 20% off (cap Rs 400); FREEDEL = free delivery (feature 6)."""
    promo = PromoCode.objects.filter(code=request.GET.get("code", "").upper(), is_active=True).first()
    return JsonResponse({"valid": bool(promo),
                         "percent_off": promo.percent_off if promo else 0,
                         "free_delivery": promo.free_delivery if promo else False})


@login_required
@require_POST
@transaction.atomic
def place_order(request):
    """Checkout: address + payment method, wallet debit, confirmation (7-8, 15)."""
    data = body(request)
    restaurant = get_object_or_404(Restaurant, pk=data["restaurant"], is_open=True)
    address = get_object_or_404(Address, pk=data["address"], user=request.user)
    lines, subtotal = [], 0
    for line in data["items"]:
        item = get_object_or_404(MenuItem, pk=line["item"], restaurant=restaurant, is_available=True)
        unit = item.price
        if line.get("variant"):
            unit += item.variants.get(pk=line["variant"]).price_delta
        unit += sum(a.price for a in AddOn.objects.filter(pk__in=line.get("addons", [])))
        qty = max(1, int(line.get("qty", 1)))
        lines.append((item, qty, unit))
        subtotal += unit * qty
    if subtotal < restaurant.min_order:
        return JsonResponse({"error": "Below minimum order"}, status=400)
    promo = PromoCode.objects.filter(code=data.get("promo", "").upper(), is_active=True).first()
    discount = min(promo.max_discount or subtotal, subtotal * promo.percent_off // 100) if promo else 0
    fee = 0 if (promo and promo.free_delivery) else restaurant.delivery_fee
    total = subtotal - discount + fee
    if data.get("payment") == Order.Payment.WALLET:
        wallet = Wallet.objects.select_for_update().get(user=request.user)
        if wallet.balance < total:
            return JsonResponse({"error": "Insufficient wallet balance"}, status=400)
        wallet.balance -= total
        wallet.save()
        WalletTransaction.objects.create(wallet=wallet, label="Order payment", amount=-total)
    order = Order.objects.create(customer=request.user, restaurant=restaurant, address=address,
                                 promo=promo, payment_method=data.get("payment", "cod"),
                                 subtotal=subtotal, discount=discount, delivery_fee=fee,
                                 total=total, note=data.get("note", ""))
    OrderItem.objects.bulk_create([OrderItem(order=order, item=i, quantity=q, unit_price=u)
                                   for i, q, u in lines])
    return JsonResponse({"order_id": order.id, "status": order.status, "total": total}, status=201)


@login_required
def order_tracking(request, pk):
    order = get_object_or_404(Order, pk=pk, customer=request.user)
    return JsonResponse({"id": order.id, "status": order.status,
                         "rider": order.rider.get_full_name() if order.rider else None,
                         "total": order.total})


@login_required
@require_POST
def advance_order(request, pk):
    """Demo/admin/rider status advance along the tracking timeline (9, 16, 17)."""
    order = get_object_or_404(Order, pk=pk)
    return JsonResponse({"status": order.advance()})


@login_required
@require_POST
def reorder(request, pk):
    """Copy a past order's items into a new cart payload (feature 12)."""
    order = get_object_or_404(Order, pk=pk, customer=request.user)
    return JsonResponse({"restaurant": order.restaurant_id,
                         "items": [{"item": i.item_id, "qty": i.quantity} for i in order.items.all()]})


@login_required
@require_POST
def review_order(request, pk):
    order = get_object_or_404(Order, pk=pk, customer=request.user, status=Order.Status.DELIVERED)
    data = body(request)
    Review.objects.update_or_create(order=order, defaults={
        "rating": min(5, max(1, int(data["rating"]))), "text": data.get("text", "")})
    agg = Review.objects.filter(order__restaurant=order.restaurant).aggregate(
        avg=Avg("rating"), n=Count("id"))
    Restaurant.objects.filter(pk=order.restaurant_id).update(
        rating=round(agg["avg"], 1), review_count=agg["n"])
    return JsonResponse({"ok": True})


@login_required
def addresses(request):
    """Address book CRUD (feature 14)."""
    if request.method == "POST":
        data = body(request)
        if data.get("id"):
            addr = get_object_or_404(Address, pk=data["id"], user=request.user)
            for f in ("label", "street", "city", "phone"):
                setattr(addr, f, data[f])
            addr.save()
        else:
            addr = Address.objects.create(user=request.user, is_default=not request.user.addresses.exists(),
                                          **{f: data[f] for f in ("label", "street", "city", "phone")})
        return JsonResponse({"id": addr.id})
    if request.method == "DELETE":
        get_object_or_404(Address, pk=body(request)["id"], user=request.user).delete()
        return JsonResponse({"ok": True})
    return JsonResponse({"addresses": list(request.user.addresses.values())})


@login_required
@require_POST
@transaction.atomic
def wallet_topup(request):
    amount = int(body(request).get("amount", 0))
    if amount < 50:
        return JsonResponse({"error": "Minimum top-up Rs 50"}, status=400)
    wallet, _ = Wallet.objects.get_or_create(user=request.user)
    wallet.balance += amount
    wallet.save()
    WalletTransaction.objects.create(wallet=wallet, label="Top-up via card", amount=amount)
    return JsonResponse({"balance": wallet.balance})


@login_required
def rider_orders(request):
    """Rider view: assigned active deliveries (feature 16)."""
    qs = Order.objects.filter(rider=request.user).exclude(status=Order.Status.DELIVERED)
    return JsonResponse({"orders": list(qs.values("id", "restaurant__name", "status", "total"))})


@login_required
def admin_analytics(request):
    """Admin KPIs + 7-day sales series for the chart (features 17-18)."""
    since = timezone.now() - timedelta(days=7)
    daily = (Order.objects.filter(created_at__gte=since)
             .extra(select={"day": "date(created_at)"}).values("day")
             .annotate(sales=Sum("total"), orders=Count("id")).order_by("day"))
    return JsonResponse({"total_orders": Order.objects.count(),
                         "revenue": Order.objects.aggregate(s=Sum("total"))["s"] or 0,
                         "daily": list(daily)})


@login_required
@require_POST
def admin_toggle_menu_item(request, pk):
    item = get_object_or_404(MenuItem, pk=pk)
    item.is_available = not item.is_available
    item.save(update_fields=["is_available"])
    return JsonResponse({"available": item.is_available})
