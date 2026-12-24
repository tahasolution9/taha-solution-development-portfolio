# PulseFit — Android Fitness App (Concept build)

Fictional concept project by **Taha Solutions**. PulseFit, its users, workouts,
leaderboard and health data are invented for demonstration; nothing here is
medical advice. The interactive demo presents the Android experience inside a
phone frame in the browser and runs entirely client-side with in-memory state:

`docs/demos/pulsefit-android/index.html`

**Stack (represented):** Kotlin, Jetpack Compose, Material 3, Navigation
Compose, ViewModel + StateFlow, Room, WorkManager reminders, Health Connect,
coroutines. `MainActivity.kt` in this folder is a representative slice of that
implementation — activity, state holder, domain models and Compose screens —
modelled on the same feature set as the demo.

## Features (28)

1. Android phone-frame UI — live status-bar clock, app bar, Material-style
   bottom navigation and five switchable screens (Home, Workouts, Health,
   Challenges, Profile) plus slide-up detail overlays
2. Dashboard activity rings — steps, calories and active minutes as SVG rings
   with legend and percentage of goal, updating live
3. Step-counter simulation — start/pause a walk; session steps, pace,
   distance, calories and rings update together, finish saves with XP
4. Water intake tracker — add/remove glasses with a visual glass row and ml
   total, goal-completion feedback
5. Calories & meal logging — quick-add meals (shake, fruit, meal) appended to
   the day's intake log
6. Daily goals — progress bars on Home and an editor (steps, calories, active
   minutes, water) on Profile that re-scales every ring and bar
7. Workouts list with category filters — Cardio / Strength / Yoga / HIIT chips
   over 8 workouts with duration, kcal and level
8. Live search — one search field filters both workouts and the exercise
   library as you type, including exercise names inside workouts
9. Favourites — heart-toggle workouts and exercises, with a
   "favourites only" filter for the workout list
10. Workout detail screen — description, minutes/kcal/level stats and the full
    exercise breakdown with sets and reps
11. Workout timer — start/pause/reset stopwatch; completing a workout credits
    calories, active minutes, workout count and XP back to the dashboard
12. Heart-rate chart (canvas) — plotted BPM history with live measurement
    simulation and resting / fat-burn / cardio zone labelling
13. Sleep tracker — stage breakdown bar (deep/light/REM/awake), log last
    night's hours and get a recalculated sleep score
14. Weight log with chart (canvas) — add today's weight, trend line and
    change-over-entries summary update
15. BMI calculator — height/weight inputs with category result, kept in sync
    with the latest logged weight
16. Guided breathing — animated 4-4-4 breathing circle with phase labels,
    start/stop
17. Streak calendar — current-month grid with completed days, today
    highlighted, and a check-in action that extends the streak
18. Achievements — 8 badges that lock/unlock from real state (steps, streak,
    hydration, workouts, heart-rate zone, sleep, challenge, weight logs)
19. Weekly challenge — join "100K Steps Week", progress bar tied to your
    leaderboard steps, bonus-activity logging after joining
20. Leaderboard — ranked competitors with medals, your row highlighted and
    re-sorted live as your steps change
21. Profile & XP — editable display name (updates greeting and avatar),
    level and XP progress bar fed by walks, workouts and check-ins
22. Reminders — toggle water/workout/sleep/weight reminders and add your own
    with a time picker
23. Settings — working toggles for notifications, vibration and wearable sync
24. Dark mode — full phone-theme switch across every screen and overlay
25. Metric/imperial units — distance and weight convert between km/kg and
    mi/lb everywhere they appear
26. Notifications panel — unread badge on the bell, tap to read, mark-all-read
    and clear-all
27. Sync status — sync-now simulation with progress state, last-synced time in
    both the app bar and Profile
28. Weekly report — 7-day step bar chart, totals for steps/workouts/sleep/
    calories, coach insight and copy-summary to clipboard

## File map

- `app/src/main/java/com/pulsefit/MainActivity.kt` — representative Kotlin /
  Jetpack Compose implementation: `MainActivity`, `PulseFitViewModel` with
  `StateFlow` UI state, domain models (workouts, goals, reminders,
  achievements), bottom-navigation shell, activity-ring composable, workout
  timer, water tracker, and notes on where Room, WorkManager and Health
  Connect plug in for a production build.
- Demo: `../../docs/demos/pulsefit-android/index.html` — single self-contained
  HTML file (inline CSS/JS, canvas charts, no external assets or CDN),
  labelled "Concept build" with a back link to Past Work.

## Notes

- Demo state is in-memory only and resets on refresh; a production Android
  build would persist with Room and sync via Health Connect / a backend.
- Health figures are illustrative sample data, not measurements.
