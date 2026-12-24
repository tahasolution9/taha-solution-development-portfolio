# AuraBank — iOS Banking App (Concept Build)

> **Concept build · Fictional brand.** AuraBank was created by Taha Solutions as a
> portfolio concept. It is not a real bank, and no real accounts or money are involved.

An interactive demo of a native-feel iPhone banking app, presented live inside an
iPhone frame (Dynamic Island, iOS status bar, tab bar, SF-style typography, grouped
lists and bottom sheets). The demo is a single self-contained HTML file with inline
CSS/JS and no external assets; a representative SwiftUI source file
(`AuraBank/ContentView.swift`) shows how the same screens map to a real iOS build.

**Live demo:** `docs/demos/aurabank-ios/index.html` (in the portfolio site repo)

## Features (26)

1. **Balance & multi-account overview** — checking, savings and travel vault, with hide/show balances
2. **Top-up** — instant +$500 top-up that updates the balance and activity feed
3. **Spending chart** — animated bar chart with Week / Month toggle and totals
4. **Transactions list** — recent activity on Home and a full Activity screen
5. **Transaction search** — live text search across payees
6. **Transaction filters** — All / Income / Spending / Bills / Transfers chips
7. **Transaction detail sheet** — iOS-style bottom sheet with receipt sharing
8. **Transfer flow** — pick beneficiary, amount and note, review sheet, Face ID confirm; balance and activity update instantly, with insufficient-balance validation
9. **Bill pay** — due bills list; paying deducts the balance and adds a transaction
10. **QR pay (mock)** — your own Aura QR code plus a simulated merchant scan-and-pay flow
11. **Scheduled payments** — view, add (name/amount/frequency) and cancel recurring payments
12. **Beneficiaries** — add/remove payees; tapping a person starts a transfer to them
13. **Card freeze** — freeze/unfreeze the debit card with a visual frozen state
14. **Card controls** — online-payment and ATM toggles, PIN reminder
15. **Spending limit** — slider ($500–$10,000) with live usage bar
16. **Budgets** — per-category progress bars, over-limit warnings, add new budgets
17. **Savings goals** — progress toward goals; "Add $100" moves real demo money from checking
18. **Currency converter** — 8 currencies, live-style demo rates, swap button, rates list
19. **Insights** — financial health score and personalised spending insights
20. **Notifications** — alerts inbox with unread badge and mark-all-read
21. **Statements** — monthly statements with a working download (text file in the demo; signed PDFs in production)
22. **Support chat (mock)** — assistant replies to balance/card/fee questions, with quick prompts
23. **Profile** — editable display name, phone and address with save
24. **Settings** — Face ID, push notifications, location security and hide-balances toggles, base currency and language pickers
25. **Dark mode** — full dark appearance for the phone UI
26. **Face ID lock screen (mock)** — iOS-style lock screen with date/time and animated Face ID unlock, plus tab-bar navigation with a back stack and toast feedback throughout

## Tech

- **Demo:** single self-contained HTML file — inline CSS/JS, no CDN or external assets, responsive (phone-first on small screens)
- **Representative native source:** SwiftUI (`AuraBank/ContentView.swift`) — `TabView` shell, observable account store, transfer flow
- State is fully client-side and in-memory; refreshing resets the demo balances

## Structure

```
aurabank-ios/
├── README.md
└── AuraBank/
    └── ContentView.swift   # representative SwiftUI implementation
```

The interactive demo itself lives in the portfolio site at
`docs/demos/aurabank-ios/index.html`.
