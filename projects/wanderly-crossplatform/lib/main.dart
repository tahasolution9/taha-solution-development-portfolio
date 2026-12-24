// Wanderly — cross-platform travel app (concept build).
//
// One Flutter codebase for Android + iOS. This representative file mirrors
// the interactive demo (docs/demos/wanderly-crossplatform/index.html):
// the same models, shared-state store, pricing/promo/refund rules, currency
// conversion and EN/UR labels. All data is fictional sample data; payments
// are mocked and no real bookings are made.
//
// Run: flutter create wanderly, replace lib/main.dart with this file,
// then `flutter run` on an Android or iOS device/emulator.

import 'package:flutter/material.dart';

void main() => runApp(const WanderlyApp());

// ---------------------------------------------------------------- models
class Destination {
  final String id, name, country, category, emoji, weather, description;
  final double pricePerNight, rating;
  final int reviewCount;
  final List<String> highlights;
  const Destination({
    required this.id, required this.name, required this.country,
    required this.category, required this.emoji, required this.weather,
    required this.description, required this.pricePerNight,
    required this.rating, required this.reviewCount, required this.highlights,
  });
}

class Trip {
  final String reference, destinationId;
  final DateTime checkIn, checkOut;
  final int adults, children;
  final double total;
  String status; // Confirmed | Cancelled
  Trip({required this.reference, required this.destinationId,
    required this.checkIn, required this.checkOut, required this.adults,
    required this.children, required this.total, this.status = 'Confirmed'});
  int get nights => checkOut.difference(checkIn).inDays;
}

class ItineraryItem {
  final int day; final String time, title; final double cost;
  const ItineraryItem(this.day, this.time, this.title, this.cost);
}

const destinations = <Destination>[
  Destination(id: 'hunza', name: 'Hunza Valley', country: 'Pakistan',
      category: 'Mountains', emoji: '🏔️', weather: '14°C ⛅',
      description: 'Terraced villages under Rakaposhi and Attabad Lake.',
      pricePerNight: 64, rating: 4.9, reviewCount: 1284,
      highlights: ['Attabad Lake boat ride', 'Baltit Fort', 'Free breakfast']),
  Destination(id: 'skardu', name: 'Skardu', country: 'Pakistan',
      category: 'Mountains', emoji: '🏞️', weather: '11°C ☀️',
      description: 'Gateway to K2: cold deserts and Shangrila Lake.',
      pricePerNight: 72, rating: 4.8, reviewCount: 964,
      highlights: ['Shangrila Lake', 'Katpana cold desert', 'Stargazing deck']),
  Destination(id: 'istanbul', name: 'Istanbul', country: 'Türkiye',
      category: 'Culture', emoji: '🕌', weather: '21°C ☀️',
      description: 'Two continents, one skyline, a Bosphorus cruise.',
      pricePerNight: 118, rating: 4.8, reviewCount: 3412,
      highlights: ['Bosphorus cruise', 'Grand Bazaar tour', 'Turkish breakfast']),
  Destination(id: 'dubai', name: 'Dubai', country: 'UAE',
      category: 'City', emoji: '🏙️', weather: '34°C ☀️',
      description: 'Burj Khalifa views, desert safaris and souks.',
      pricePerNight: 164, rating: 4.7, reviewCount: 4205,
      highlights: ['Burj Khalifa deck', 'Desert safari', 'Marina cruise']),
  Destination(id: 'maldives', name: 'Maldives', country: 'Maldives',
      category: 'Beach', emoji: '🏝️', weather: '29°C 🏖️',
      description: 'Overwater villas and house-reef snorkelling.',
      pricePerNight: 289, rating: 5.0, reviewCount: 1876,
      highlights: ['Overwater villa', 'Snorkel with turtles', 'Spa credit']),
  // …Swat Valley, Baku and Bangkok follow the same shape (see demo data).
];

// ------------------------------------------------------- currency + i18n
const rates = {'USD': 1.0, 'PKR': 280.0, 'EUR': 0.92, 'GBP': 0.79, 'AED': 3.67};
const symbols = {'USD': '\$', 'PKR': 'Rs ', 'EUR': '€', 'GBP': '£', 'AED': 'AED '};

const labels = {
  'en': {'explore': 'Explore', 'map': 'Map', 'saved': 'Saved',
         'trips': 'Trips', 'more': 'More', 'book': 'Book now'},
  'ur': {'explore': 'دریافت', 'map': 'نقشہ', 'saved': 'محفوظ',
         'trips': 'سفر', 'more': 'مزید', 'book': 'ابھی بک کریں'},
};

// ------------------------------------------------------------- pricing
class Quote {
  final double base, discount, transfer, taxes, fee, total;
  const Quote(this.base, this.discount, this.transfer, this.taxes, this.fee, this.total);
}

/// Base = nightly × nights × rooms; WANDER10 = 10% off base;
/// transfer $25 (free with FLYFREE); then 12% taxes + 5% service fee.
Quote quoteFor(Destination d, {required int nights, required int rooms,
    required bool transfer, required String promo}) {
  final base = d.pricePerNight * nights * rooms;
  final discount = promo == 'WANDER10' ? (base * 0.10).roundToDouble() : 0.0;
  final transferFee = transfer ? (promo == 'FLYFREE' ? 0.0 : 25.0) : 0.0;
  final taxes = ((base - discount) * 0.12).roundToDouble();
  final fee = ((base - discount) * 0.05).roundToDouble();
  return Quote(base, discount, transferFee, taxes, fee,
      base - discount + transferFee + taxes + fee);
}

/// Tiered cancellation refund: 14+ days 90% · 7–13 70% · 3–6 40% · <3 10%.
double refundFor(Trip trip, DateTime today) {
  final days = trip.checkIn.difference(today).inDays;
  final pct = days >= 14 ? 0.90 : days >= 7 ? 0.70 : days >= 3 ? 0.40 : 0.10;
  return (trip.total * pct).roundToDouble();
}

// ------------------------------------------------- shared state (store)
/// One store drives every screen on both platforms — in production this is
/// backed by the account API, so Android and iOS stay in sync. The demo
/// renders this same store into two phone frames to visualise that sync.
class WanderlyStore extends ChangeNotifier {
  final wishlist = <String>{'hunza'};
  final trips = <Trip>[];
  final itinerary = <ItineraryItem>[
    const ItineraryItem(1, '09:00', 'Attabad Lake boat ride', 18),
    const ItineraryItem(2, '06:00', "Eagle's Nest sunrise", 0),
  ];
  final notifications = <String>[
    '🎉 Welcome! Use WANDER10 for 10% off your first booking.',
  ];
  String language = 'en';      // 'en' | 'ur'
  String currency = 'USD';
  bool darkMode = false;
  bool offline = false;        // cached content only; booking paused
  String profileName = 'Tanseer Nasir';
  int rewardPoints = 1240;

  void refresh() => notifyListeners();
  String t(String key) => labels[language]![key] ?? key;
  String money(double usd) =>
      '${symbols[currency]}${(usd * rates[currency]!).toStringAsFixed(0)}';

  void toggleWishlist(String id) {
    if (wishlist.contains(id)) { wishlist.remove(id); } else { wishlist.add(id); }
    notifyListeners(); // every device/screen rebuilds from the same state
  }

  Trip confirmBooking(Destination d, DateTime checkIn, DateTime checkOut,
      {int adults = 2, int children = 0, int rooms = 1,
       bool transfer = false, String promo = ''}) {
    if (offline) throw StateError('Offline — reconnect to confirm.');
    final q = quoteFor(d, nights: checkOut.difference(checkIn).inDays,
        rooms: rooms, transfer: transfer, promo: promo);
    final trip = Trip(
      reference: 'WND-${DateTime.now().millisecondsSinceEpoch % 100000}',
      destinationId: d.id, checkIn: checkIn, checkOut: checkOut,
      adults: adults, children: children, total: q.total);
    trips.insert(0, trip);
    rewardPoints += q.total.round(); // 1 point per $1
    notifications.insert(0, '🎉 Booking confirmed: ${d.name} (${trip.reference})');
    notifyListeners();
    return trip;
  }

  void cancelTrip(Trip trip) {
    final refund = refundFor(trip, DateTime.now());
    trip.status = 'Cancelled';
    notifications.insert(0, '↩️ Cancelled. Refund ${money(refund)}.');
    notifyListeners();
  }
}

// ------------------------------------------------------------------- app
class WanderlyApp extends StatefulWidget {
  const WanderlyApp({super.key});
  @override State<WanderlyApp> createState() => _WanderlyAppState();
}

class _WanderlyAppState extends State<WanderlyApp> {
  final store = WanderlyStore();
  @override Widget build(BuildContext context) => AnimatedBuilder(
        animation: store,
        builder: (_, __) => MaterialApp(
          title: 'Wanderly',
          debugShowCheckedModeBanner: false,
          themeMode: store.darkMode ? ThemeMode.dark : ThemeMode.light,
          theme: ThemeData(colorSchemeSeed: const Color(0xFF0E7C86),
              useMaterial3: true),
          darkTheme: ThemeData(colorSchemeSeed: const Color(0xFF2DD4BF),
              brightness: Brightness.dark, useMaterial3: true),
          home: HomeShell(store: store),
        ),
      );
}

class HomeShell extends StatefulWidget {
  final WanderlyStore store;
  const HomeShell({super.key, required this.store});
  @override State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int tab = 0;
  @override Widget build(BuildContext context) {
    final s = widget.store;
    final pages = [
      ExploreScreen(store: s),
      const Center(child: Text('🗺️ Map — Google Maps / Mapbox SDK')),
      SavedScreen(store: s),
      TripsScreen(store: s),
      MoreScreen(store: s),
    ];
    return Scaffold(
      appBar: AppBar(
        title: const Text('Wanderly', style: TextStyle(fontWeight: FontWeight.w900)),
        actions: [
          TextButton(
            onPressed: () => setState(
                () => s.language = s.language == 'en' ? 'ur' : 'en'),
            child: Text(s.language == 'en' ? 'اردو' : 'EN')),
          IconButton(icon: const Icon(Icons.notifications_outlined),
              onPressed: () {}),
        ],
      ),
      body: Column(children: [
        if (s.offline)
          const MaterialBanner(content: Text('📴 Offline — cached content'),
              actions: [SizedBox.shrink()]),
        Expanded(child: pages[tab]),
      ]),
      bottomNavigationBar: NavigationBar(
        selectedIndex: tab,
        onDestinationSelected: (i) => setState(() => tab = i),
        destinations: [
          NavigationDestination(icon: const Icon(Icons.explore), label: s.t('explore')),
          NavigationDestination(icon: const Icon(Icons.map), label: s.t('map')),
          NavigationDestination(icon: const Icon(Icons.favorite), label: s.t('saved')),
          NavigationDestination(icon: const Icon(Icons.luggage), label: s.t('trips')),
          NavigationDestination(icon: const Icon(Icons.menu), label: s.t('more')),
        ],
      ),
    );
  }
}

// --------------------------------------------------------------- screens
class ExploreScreen extends StatefulWidget {
  final WanderlyStore store;
  const ExploreScreen({super.key, required this.store});
  @override State<ExploreScreen> createState() => _ExploreScreenState();
}

class _ExploreScreenState extends State<ExploreScreen> {
  String query = '', category = 'All';
  @override Widget build(BuildContext context) {
    final s = widget.store;
    final list = destinations.where((d) =>
        (category == 'All' || d.category == category) &&
        '${d.name} ${d.country}'.toLowerCase().contains(query.toLowerCase()));
    return ListView(padding: const EdgeInsets.all(16), children: [
      Text('Where to next?', style: Theme.of(context).textTheme.headlineSmall),
      const SizedBox(height: 12),
      SearchBar(hintText: 'Search Hunza, Dubai, beach…',
          onChanged: (v) => setState(() => query = v)),
      const SizedBox(height: 12),
      Wrap(spacing: 8, children: [
        for (final c in ['All', 'Mountains', 'Beach', 'City', 'Culture'])
          ChoiceChip(label: Text(c), selected: category == c,
              onSelected: (_) => setState(() => category = c)),
      ]),
      const SizedBox(height: 12),
      for (final d in list) DestinationCard(store: s, destination: d),
    ]);
  }
}

class DestinationCard extends StatelessWidget {
  final WanderlyStore store; final Destination destination;
  const DestinationCard({super.key, required this.store, required this.destination});
  @override Widget build(BuildContext context) {
    final d = destination, wished = store.wishlist.contains(d.id);
    return Card(child: ListTile(
      leading: Text(d.emoji, style: const TextStyle(fontSize: 32)),
      title: Text('${d.name}, ${d.country}',
          style: const TextStyle(fontWeight: FontWeight.w800)),
      subtitle: Text('★ ${d.rating} (${d.reviewCount}) · ${d.weather}\n'
          '${store.money(d.pricePerNight)} / night'),
      isThreeLine: true,
      trailing: IconButton(
        icon: Icon(wished ? Icons.favorite : Icons.favorite_border,
            color: wished ? Colors.red : null),
        onPressed: () => store.toggleWishlist(d.id)),
      onTap: () => Navigator.push(context, MaterialPageRoute(
          builder: (_) => DetailScreen(store: store, destination: d))),
    ));
  }
}

class DetailScreen extends StatelessWidget {
  final WanderlyStore store; final Destination destination;
  const DetailScreen({super.key, required this.store, required this.destination});
  @override Widget build(BuildContext context) {
    final d = destination;
    return Scaffold(
      appBar: AppBar(title: Text(d.name)),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        Text(d.emoji, style: const TextStyle(fontSize: 72),
            textAlign: TextAlign.center),
        Text('${d.name}, ${d.country}',
            style: Theme.of(context).textTheme.headlineSmall),
        Text('★ ${d.rating} · ${d.reviewCount} reviews · ${d.weather}'),
        const SizedBox(height: 8),
        Text(d.description),
        const SizedBox(height: 12),
        Wrap(spacing: 8, children: [
          for (final h in d.highlights) Chip(label: Text('✓ $h')),
        ]),
        const SizedBox(height: 20),
        FilledButton(
          onPressed: store.offline ? null : () {
            // Booking flow: date-range picker → travellers → promo →
            // payment (card/wallet/points) → review → confirmBooking().
            final trip = store.confirmBooking(d,
                DateTime(2027, 1, 12), DateTime(2027, 1, 15),
                promo: 'WANDER10');
            ScaffoldMessenger.of(context).showSnackBar(SnackBar(
                content: Text('🎉 Booked ${d.name} · ${trip.reference}')));
            Navigator.pop(context);
          },
          child: Text('${store.t('book')} · '
              '${store.money(d.pricePerNight)} / night')),
      ]),
    );
  }
}

class SavedScreen extends StatelessWidget {
  final WanderlyStore store;
  const SavedScreen({super.key, required this.store});
  @override Widget build(BuildContext context) {
    final saved = destinations.where((d) => store.wishlist.contains(d.id));
    if (saved.isEmpty) return const Center(child: Text('🤍 Nothing saved yet'));
    return ListView(padding: const EdgeInsets.all(16), children: [
      for (final d in saved) DestinationCard(store: store, destination: d),
    ]);
  }
}

class TripsScreen extends StatelessWidget {
  final WanderlyStore store;
  const TripsScreen({super.key, required this.store});
  @override Widget build(BuildContext context) {
    if (store.trips.isEmpty) {
      return const Center(child: Text('🧳 No trips yet — book a destination'));
    }
    return ListView(padding: const EdgeInsets.all(16), children: [
      for (final trip in store.trips)
        Card(child: ListTile(
          title: Text('${trip.destinationId} · ${trip.reference}'),
          subtitle: Text('${trip.nights} nights · ${trip.adults} adults · '
              '${store.money(trip.total)} · ${trip.status}'),
          trailing: trip.status == 'Confirmed'
              ? TextButton(onPressed: () => store.cancelTrip(trip),
                  child: const Text('Cancel'))
              : null,
        )),
    ]);
  }
}

class MoreScreen extends StatelessWidget {
  final WanderlyStore store;
  const MoreScreen({super.key, required this.store});
  @override Widget build(BuildContext context) => ListView(
        padding: const EdgeInsets.all(16),
        children: [
          ListTile(leading: const Icon(Icons.stars),
              title: Text('${store.rewardPoints} reward points'),
              subtitle: Text(store.profileName)),
          SwitchListTile(title: const Text('🌙 Dark mode'),
              value: store.darkMode,
              onChanged: (v) { store.darkMode = v; store.refresh(); }),
          SwitchListTile(title: const Text('📴 Offline mode'),
              value: store.offline,
              onChanged: (v) { store.offline = v; store.refresh(); }),
          ListTile(leading: const Icon(Icons.currency_exchange),
              title: const Text('Currency'),
              trailing: DropdownButton<String>(
                value: store.currency,
                items: [for (final c in rates.keys)
                  DropdownMenuItem(value: c, child: Text(c))],
                onChanged: (v) { store.currency = v!; store.refresh(); })),
          const ListTile(leading: Icon(Icons.support_agent),
              title: Text('Support chat'),
              subtitle: Text('FAQ + agent replies (mock in demo)')),
        ],
      );
}
