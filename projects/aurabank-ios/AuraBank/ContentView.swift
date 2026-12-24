//
//  ContentView.swift
//  AuraBank — iOS banking app (concept build by Taha Solutions)
//
//  Representative SwiftUI implementation of the interactive web demo.
//  AuraBank is a fictional brand; no real banking is performed.
//

import SwiftUI
import LocalAuthentication

// MARK: - Models

struct Account: Identifiable {
    let id = UUID()
    let name: String
    let last4: String
    var balance: Decimal
}

struct Transaction: Identifiable {
    let id = UUID()
    let title: String
    let category: String
    let amount: Decimal          // negative = money out
    let date: Date
    let icon: String
}

struct Beneficiary: Identifiable {
    let id = UUID()
    let name: String
    let last4: String
}

// MARK: - Store

@MainActor
final class BankStore: ObservableObject {
    @Published var checking = Account(name: "Aura Checking", last4: "4821", balance: 12_480.55)
    @Published var savings  = Account(name: "Savings",       last4: "9034", balance: 28_940.00)
    @Published var hideBalances = false
    @Published var cardFrozen = false
    @Published var monthlyLimit: Double = 3_000
    @Published var transactions: [Transaction] = [
        .init(title: "Salary — Northwind Studio", category: "income",   amount: 4_850,  date: .now, icon: "briefcase.fill"),
        .init(title: "Blue Bottle Coffee",        category: "spending", amount: -6.75,  date: .now, icon: "cup.and.saucer.fill"),
        .init(title: "Electric — Austin Energy",  category: "bills",    amount: -96.40, date: .now, icon: "bolt.fill"),
    ]
    @Published var beneficiaries: [Beneficiary] = [
        .init(name: "Maya Chen", last4: "7712"),
        .init(name: "Sam Ortiz", last4: "3098"),
        .init(name: "Priya Nair", last4: "5541"),
    ]

    /// Moves money out of checking and records the transaction.
    /// Returns false (and changes nothing) on insufficient funds.
    @discardableResult
    func spend(_ amount: Decimal, title: String, category: String, icon: String) -> Bool {
        guard amount > 0, amount <= checking.balance else { return false }
        checking.balance -= amount
        transactions.insert(
            Transaction(title: title, category: category, amount: -amount, date: .now, icon: icon),
            at: 0
        )
        return true
    }

    func topUp(_ amount: Decimal = 500) {
        checking.balance += amount
        transactions.insert(
            Transaction(title: "Top-up from linked bank", category: "income",
                        amount: amount, date: .now, icon: "plus.circle.fill"),
            at: 0
        )
    }
}

// MARK: - Face ID

enum Biometrics {
    static func authenticate(reason: String) async -> Bool {
        let context = LAContext()
        var error: NSError?
        guard context.canEvaluatePolicy(.deviceOwnerAuthenticationWithBiometrics, error: &error)
        else { return false }
        return (try? await context.evaluatePolicy(
            .deviceOwnerAuthenticationWithBiometrics, localizedReason: reason)) ?? false
    }
}

// MARK: - Root

struct ContentView: View {
    @StateObject private var store = BankStore()
    @AppStorage("darkMode") private var darkMode = false
    @State private var locked = false

    var body: some View {
        TabView {
            HomeView().tabItem { Label("Home", systemImage: "house.fill") }
            ActivityView().tabItem { Label("Activity", systemImage: "list.bullet") }
            TransferView().tabItem { Label("Pay", systemImage: "arrow.up.right") }
            CardsView().tabItem { Label("Cards", systemImage: "creditcard.fill") }
            SettingsView(locked: $locked).tabItem { Label("More", systemImage: "ellipsis") }
        }
        .environmentObject(store)
        .preferredColorScheme(darkMode ? .dark : .light)
        .fullScreenCover(isPresented: $locked) {
            LockView { locked = false }
        }
    }
}

// MARK: - Home

struct HomeView: View {
    @EnvironmentObject private var store: BankStore

    var body: some View {
        NavigationStack {
            List {
                Section {
                    VStack(alignment: .leading, spacing: 8) {
                        Text("Aura Checking ··\(store.checking.last4)")
                            .font(.subheadline).foregroundStyle(.white.opacity(0.85))
                        Text(store.hideBalances ? "$ ••••••"
                             : store.checking.balance.formatted(.currency(code: "USD")))
                            .font(.largeTitle.bold()).foregroundStyle(.white)
                        Button(store.hideBalances ? "Show" : "Hide") {
                            store.hideBalances.toggle()
                        }
                        .buttonStyle(.bordered).tint(.white)
                    }
                    .padding()
                    .background(LinearGradient(colors: [.indigo, .blue, .cyan],
                                               startPoint: .topLeading, endPoint: .bottomTrailing),
                                in: RoundedRectangle(cornerRadius: 24))
                    .listRowInsets(EdgeInsets())
                }
                Section("Recent activity") {
                    ForEach(store.transactions.prefix(5)) { TransactionRow(tx: $0) }
                }
            }
            .navigationTitle("Good morning, Alex")
            .toolbar {
                Button { store.topUp() } label: { Image(systemName: "plus") }
            }
        }
    }
}

struct TransactionRow: View {
    let tx: Transaction
    var body: some View {
        HStack {
            Image(systemName: tx.icon)
                .frame(width: 40, height: 40)
                .background(.indigo.opacity(0.12), in: RoundedRectangle(cornerRadius: 12))
            VStack(alignment: .leading) {
                Text(tx.title).font(.subheadline.weight(.semibold))
                Text(tx.date, style: .date).font(.caption).foregroundStyle(.secondary)
            }
            Spacer()
            Text(tx.amount.formatted(.currency(code: "USD")))
                .fontWeight(.bold)
                .foregroundStyle(tx.amount > 0 ? .green : .primary)
        }
    }
}

// MARK: - Activity (search + filter)

struct ActivityView: View {
    @EnvironmentObject private var store: BankStore
    @State private var query = ""
    @State private var filter = "all"
    private let filters = ["all", "income", "spending", "bills", "transfers"]

    private var visible: [Transaction] {
        store.transactions.filter {
            (filter == "all" || $0.category == filter) &&
            (query.isEmpty || $0.title.localizedCaseInsensitiveContains(query))
        }
    }

    var body: some View {
        NavigationStack {
            List(visible) { TransactionRow(tx: $0) }
                .navigationTitle("Activity")
                .searchable(text: $query, prompt: "Search transactions")
                .toolbar {
                    Picker("Filter", selection: $filter) {
                        ForEach(filters, id: \.self) { Text($0.capitalized).tag($0) }
                    }
                    .pickerStyle(.segmented)
                }
        }
    }
}

// MARK: - Transfer

struct TransferView: View {
    @EnvironmentObject private var store: BankStore
    @State private var beneficiary = "Maya Chen"
    @State private var amount = ""
    @State private var confirming = false
    @State private var error: String?

    private var value: Decimal { Decimal(string: amount) ?? 0 }

    var body: some View {
        NavigationStack {
            Form {
                Picker("To", selection: $beneficiary) {
                    ForEach(store.beneficiaries) { Text($0.name).tag($0.name) }
                }
                TextField("Amount (USD)", text: $amount)
                    .keyboardType(.decimalPad)
                LabeledContent("Fee", value: "Free · Instant")
                LabeledContent("Balance after",
                               value: (store.checking.balance - value)
                                   .formatted(.currency(code: "USD")))
                Button("Review transfer") { confirming = true }
                    .disabled(value <= 0)
            }
            .navigationTitle("Transfer")
            .confirmationDialog("Send \(value.formatted(.currency(code: "USD"))) to \(beneficiary)?",
                                isPresented: $confirming, titleVisibility: .visible) {
                Button("Confirm with Face ID") { Task { await send() } }
                Button("Cancel", role: .cancel) {}
            }
            .alert("Transfer failed", isPresented: .constant(error != nil)) {
                Button("OK") { error = nil }
            } message: { Text(error ?? "") }
        }
    }

    private func send() async {
        guard await Biometrics.authenticate(reason: "Confirm your transfer") else {
            error = "Face ID was not recognised."
            return
        }
        if !store.spend(value, title: "Transfer to \(beneficiary)",
                        category: "transfers", icon: "arrow.up.right") {
            error = "Insufficient balance."
        } else {
            amount = ""
        }
    }
}

// MARK: - Cards

struct CardsView: View {
    @EnvironmentObject private var store: BankStore

    var body: some View {
        NavigationStack {
            Form {
                Section {
                    VStack(alignment: .leading, spacing: 28) {
                        Text("Aura").font(.title3.bold())
                        Text("5312  ••••  ••••  4821").tracking(2)
                        HStack {
                            Text("ALEX MORGAN")
                            Spacer()
                            if store.cardFrozen { Label("FROZEN", systemImage: "snowflake") }
                        }
                        .font(.caption)
                    }
                    .foregroundStyle(.white)
                    .padding(20)
                    .background(LinearGradient(colors: [.black, .blue, .purple],
                                               startPoint: .topLeading, endPoint: .bottomTrailing),
                                in: RoundedRectangle(cornerRadius: 24))
                    .saturation(store.cardFrozen ? 0 : 1)
                    .listRowInsets(EdgeInsets())
                }
                Toggle("Freeze card", isOn: $store.cardFrozen)
                Section("Monthly spending limit") {
                    Slider(value: $store.monthlyLimit, in: 500...10_000, step: 250)
                    Text("Limit: \(store.monthlyLimit.formatted(.currency(code: "USD")))")
                        .foregroundStyle(.secondary)
                }
            }
            .navigationTitle("Cards")
        }
    }
}

// MARK: - Settings & lock

struct SettingsView: View {
    @AppStorage("darkMode") private var darkMode = false
    @AppStorage("faceID") private var faceID = true
    @Binding var locked: Bool

    var body: some View {
        NavigationStack {
            Form {
                Toggle("Face ID", isOn: $faceID)
                Toggle("Dark mode", isOn: $darkMode)
                Button("Lock app now") { locked = true }
            }
            .navigationTitle("Settings")
        }
    }
}

struct LockView: View {
    var onUnlock: () -> Void
    @State private var unlocked = false

    var body: some View {
        ZStack {
            LinearGradient(colors: [.indigo, .blue, .cyan],
                           startPoint: .top, endPoint: .bottom)
                .ignoresSafeArea()
            VStack(spacing: 18) {
                Text(Date.now, style: .time)
                    .font(.system(size: 72, weight: .bold)).foregroundStyle(.white)
                Image(systemName: unlocked ? "checkmark.circle.fill" : "faceid")
                    .font(.system(size: 72)).foregroundStyle(.white)
                Button("Authenticate with Face ID") {
                    Task {
                        if await Biometrics.authenticate(reason: "Unlock AuraBank") {
                            unlocked = true
                            try? await Task.sleep(for: .milliseconds(600))
                            onUnlock()
                        }
                    }
                }
                .buttonStyle(.borderedProminent).tint(.white).foregroundStyle(.blue)
            }
        }
    }
}

#Preview {
    ContentView()
}
