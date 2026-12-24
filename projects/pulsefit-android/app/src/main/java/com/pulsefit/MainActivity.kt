package com.pulsefit

/**
 * PulseFit — Android fitness app (Taha Solutions concept build).
 *
 * Representative slice of the production implementation: activity entry point,
 * a ViewModel exposing immutable UI state via StateFlow, domain models, and
 * Jetpack Compose / Material 3 screens (bottom navigation, activity rings,
 * workout timer, water tracker). The interactive browser demo in
 * docs/demos/pulsefit-android/index.html mirrors this feature set.
 *
 * Production wiring (not shown): Room for local persistence, WorkManager for
 * reminders, Health Connect for steps / heart rate / sleep, and a repository
 * layer syncing to the PulseFit backend.
 */

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

// ---------------------------------------------------------------------------
// Domain models
// ---------------------------------------------------------------------------

data class DailyGoals(
    val steps: Int = 10_000,
    val caloriesKcal: Int = 600,
    val activeMinutes: Int = 60,
    val waterGlasses: Int = 8,
)

data class Workout(
    val id: Int,
    val name: String,
    val category: String, // Cardio, Strength, Yoga, HIIT
    val minutes: Int,
    val kcal: Int,
    val level: String,
    val exercises: List<Pair<String, String>>, // name -> sets/reps
    val isFavourite: Boolean = false,
)

data class Reminder(val title: String, val schedule: String, val enabled: Boolean)

data class Achievement(val icon: String, val title: String, val unlocked: Boolean)

data class PulseFitUiState(
    val displayName: String = "Alex Khan",
    val steps: Int = 7_248,
    val caloriesBurned: Int = 412,
    val activeMinutes: Int = 38,
    val waterGlasses: Int = 5,
    val mealCalories: Int = 1_460,
    val heartRateBpm: Int = 72,
    val sleepHours: Double = 7.4,
    val weightKg: Double = 72.4,
    val streakDays: Int = 12,
    val checkedInToday: Boolean = false,
    val joinedChallenge: Boolean = false,
    val xp: Int = 2_720,
    val workoutsCompleted: Int = 5,
    val darkMode: Boolean = false,
    val imperialUnits: Boolean = false,
    val goals: DailyGoals = DailyGoals(),
    val reminders: List<Reminder> = listOf(
        Reminder("Drink water", "Every 2 hours", true),
        Reminder("Workout time", "6:00 PM", true),
        Reminder("Wind down for sleep", "10:30 PM", false),
    ),
    val lastSyncedLabel: String = "Synced just now",
) {
    val distanceKm: Double get() = steps * 0.00075
    val stepGoalFraction: Float get() = (steps.toFloat() / goals.steps).coerceIn(0f, 1f)
}

// ---------------------------------------------------------------------------
// ViewModel — single source of truth, mirrors the demo's in-memory state
// ---------------------------------------------------------------------------

class PulseFitViewModel : ViewModel() {

    private val _uiState = MutableStateFlow(PulseFitUiState())
    val uiState: StateFlow<PulseFitUiState> = _uiState

    private var walkJob: Job? = null
    private var timerJob: Job? = null

    /** Simulates the step sensor; production reads Health Connect instead. */
    fun startWalk() {
        if (walkJob?.isActive == true) return
        walkJob = viewModelScope.launch {
            while (true) {
                delay(700)
                _uiState.update {
                    it.copy(
                        steps = it.steps + (3..6).random(),
                        caloriesBurned = it.caloriesBurned + 1,
                    )
                }
            }
        }
    }

    fun pauseWalk() {
        walkJob?.cancel()
    }

    fun finishWalk() {
        pauseWalk()
        _uiState.update { it.copy(xp = it.xp + 40) }
    }

    fun changeWater(delta: Int) = _uiState.update {
        it.copy(waterGlasses = (it.waterGlasses + delta).coerceIn(0, it.goals.waterGlasses))
    }

    fun logMeal(kcal: Int) = _uiState.update { it.copy(mealCalories = it.mealCalories + kcal) }

    fun logSleep(hours: Double) = _uiState.update { it.copy(sleepHours = hours) }

    fun logWeight(kg: Double) = _uiState.update { it.copy(weightKg = kg) }

    fun checkIn() = _uiState.update {
        if (it.checkedInToday) it
        else it.copy(checkedInToday = true, streakDays = it.streakDays + 1, xp = it.xp + 25)
    }

    fun joinChallenge() = _uiState.update { it.copy(joinedChallenge = true) }

    fun completeWorkout(workout: Workout) = _uiState.update {
        it.copy(
            caloriesBurned = it.caloriesBurned + workout.kcal,
            activeMinutes = it.activeMinutes + workout.minutes,
            workoutsCompleted = it.workoutsCompleted + 1,
            xp = it.xp + 120,
        )
    }

    fun updateGoals(goals: DailyGoals) = _uiState.update { it.copy(goals = goals) }

    fun toggleReminder(index: Int) = _uiState.update { state ->
        state.copy(
            reminders = state.reminders.mapIndexed { i, r ->
                if (i == index) r.copy(enabled = !r.enabled) else r
            },
        )
    }

    fun setDarkMode(enabled: Boolean) = _uiState.update { it.copy(darkMode = enabled) }
    fun setImperialUnits(enabled: Boolean) = _uiState.update { it.copy(imperialUnits = enabled) }

    fun syncNow() {
        viewModelScope.launch {
            _uiState.update { it.copy(lastSyncedLabel = "Syncing…") }
            delay(1_100) // repository.sync() in production
            _uiState.update { it.copy(lastSyncedLabel = "Synced just now") }
        }
    }

    /** Achievements derive from state, exactly as in the demo. */
    fun achievements(state: PulseFitUiState): List<Achievement> = listOf(
        Achievement("👣", "10K Steps", state.steps >= state.goals.steps),
        Achievement("🔥", "12-Day Streak", state.streakDays >= 12),
        Achievement("💧", "Hydrated", state.waterGlasses >= state.goals.waterGlasses),
        Achievement("🏋️", "5 Workouts", state.workoutsCompleted >= 5),
        Achievement("😴", "Sleep Star", state.sleepHours >= 8.0),
        Achievement("🏆", "Challenger", state.joinedChallenge),
    )

    companion object {
        val sampleWorkouts = listOf(
            Workout(1, "Morning Run", "Cardio", 25, 280, "Medium",
                listOf("Warm-up walk" to "5 min", "Easy run" to "15 min", "Intervals" to "4 × 1 min")),
            Workout(2, "Full Body Strength", "Strength", 40, 320, "Hard",
                listOf("Squats" to "4 × 10", "Push-ups" to "4 × 12", "Rows" to "3 × 12")),
            Workout(3, "Sunrise Yoga", "Yoga", 20, 110, "Easy",
                listOf("Cat-cow" to "2 min", "Sun salutation" to "6 rounds")),
            Workout(4, "HIIT Blast", "HIIT", 18, 260, "Hard",
                listOf("Burpees" to "40s on / 20s off", "Jump squats" to "4 rounds")),
        )
    }
}

// ---------------------------------------------------------------------------
// Activity + app shell
// ---------------------------------------------------------------------------

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContent { PulseFitApp(PulseFitViewModel()) }
    }
}

enum class Tab(val label: String, val icon: String) {
    HOME("Home", "⌂"), WORKOUTS("Workouts", "🏋️"), HEALTH("Health", "❤️"),
    CHALLENGES("Challenges", "🏆"), PROFILE("Profile", "👤"),
}

@Composable
fun PulseFitApp(viewModel: PulseFitViewModel) {
    val state by viewModel.uiState.collectAsState()
    var tab by remember { mutableStateOf(Tab.HOME) }

    MaterialTheme(colorScheme = if (state.darkMode) darkColorScheme() else lightColorScheme()) {
        Surface(modifier = Modifier.fillMaxSize()) {
            Scaffold(
                bottomBar = {
                    NavigationBar {
                        Tab.entries.forEach { item ->
                            NavigationBarItem(
                                selected = tab == item,
                                onClick = { tab = item },
                                icon = { Text(item.icon) },
                                label = { Text(item.label) },
                            )
                        }
                    }
                },
            ) { padding ->
                Column(modifier = Modifier.padding(padding).padding(16.dp)) {
                    Text("PulseFit", style = MaterialTheme.typography.headlineSmall,
                        fontWeight = FontWeight.Bold)
                    Text(state.lastSyncedLabel, style = MaterialTheme.typography.bodySmall)
                    Spacer(Modifier.height(16.dp))
                    when (tab) {
                        Tab.HOME -> HomeScreen(state, viewModel)
                        Tab.WORKOUTS -> WorkoutsScreen(viewModel)
                        Tab.HEALTH -> HealthScreen(state)
                        Tab.CHALLENGES -> ChallengesScreen(state, viewModel)
                        Tab.PROFILE -> ProfileScreen(state, viewModel)
                    }
                }
            }
        }
    }
}

// ---------------------------------------------------------------------------
// Screens (representative)
// ---------------------------------------------------------------------------

@Composable
fun HomeScreen(state: PulseFitUiState, viewModel: PulseFitViewModel) {
    Column(verticalArrangement = Arrangement.spacedBy(16.dp)) {
        Text("Good morning, ${state.displayName.substringBefore(' ')} 👋",
            style = MaterialTheme.typography.titleLarge)
        Row(verticalAlignment = Alignment.CenterVertically) {
            ActivityRings(state, Modifier.size(150.dp))
            Spacer(Modifier.size(16.dp))
            Column {
                Text("Steps  ${state.steps} / ${state.goals.steps}")
                Text("Calories  ${state.caloriesBurned} / ${state.goals.caloriesKcal} kcal")
                Text("Active  ${state.activeMinutes} / ${state.goals.activeMinutes} min")
                Text("🔥 ${state.streakDays}-day streak")
            }
        }
        Card(modifier = Modifier.fillMaxWidth()) {
            Column(Modifier.padding(16.dp)) {
                Text("💧 Water — ${state.waterGlasses} / ${state.goals.waterGlasses} glasses",
                    fontWeight = FontWeight.Bold)
                Row {
                    Button(onClick = { viewModel.changeWater(-1) }) { Text("− Remove") }
                    Spacer(Modifier.size(12.dp))
                    Button(onClick = { viewModel.changeWater(1) }) { Text("+ Add glass") }
                }
            }
        }
        Row {
            Button(onClick = { viewModel.startWalk() }) { Text("▶ Start walk") }
            Spacer(Modifier.size(12.dp))
            Button(onClick = { viewModel.finishWalk() }) { Text("Finish & save") }
        }
    }
}

/** Three concentric progress rings: steps, calories, active minutes. */
@Composable
fun ActivityRings(state: PulseFitUiState, modifier: Modifier = Modifier) {
    val fractions = listOf(
        state.stepGoalFraction to Color(0xFF00C853),
        (state.caloriesBurned.toFloat() / state.goals.caloriesKcal).coerceIn(0f, 1f) to Color(0xFFF97316),
        (state.activeMinutes.toFloat() / state.goals.activeMinutes).coerceIn(0f, 1f) to Color(0xFF0284C7),
    )
    Box(modifier, contentAlignment = Alignment.Center) {
        Canvas(Modifier.fillMaxSize()) {
            fractions.forEachIndexed { index, (fraction, color) ->
                val inset = index * 34f
                val arcSize = Size(size.width - inset * 2, size.height - inset * 2)
                drawArc(
                    color = color.copy(alpha = 0.18f), startAngle = -90f, sweepAngle = 360f,
                    useCenter = false, topLeft = androidx.compose.ui.geometry.Offset(inset, inset),
                    size = arcSize, style = Stroke(width = 26f, cap = StrokeCap.Round),
                )
                drawArc(
                    color = color, startAngle = -90f, sweepAngle = 360f * fraction,
                    useCenter = false, topLeft = androidx.compose.ui.geometry.Offset(inset, inset),
                    size = arcSize, style = Stroke(width = 26f, cap = StrokeCap.Round),
                )
            }
        }
        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            Text("${state.steps}", fontWeight = FontWeight.Bold)
            Text("steps", style = MaterialTheme.typography.bodySmall)
        }
    }
}

@Composable
fun WorkoutsScreen(viewModel: PulseFitViewModel) {
    LazyColumn(verticalArrangement = Arrangement.spacedBy(12.dp)) {
        items(PulseFitViewModel.sampleWorkouts) { workout ->
            Card(modifier = Modifier.fillMaxWidth()) {
                Column(Modifier.padding(16.dp)) {
                    Text(workout.name, fontWeight = FontWeight.Bold)
                    Text("${workout.category} · ${workout.minutes} min · ${workout.kcal} kcal · ${workout.level}")
                    workout.exercises.forEach { (name, sets) -> Text("• $name — $sets") }
                    Button(onClick = { viewModel.completeWorkout(workout) }) {
                        Text("Complete workout")
                    }
                }
            }
        }
    }
}

@Composable
fun HealthScreen(state: PulseFitUiState) {
    Column(verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Text("❤️ Heart rate  ${state.heartRateBpm} bpm")
        Text("😴 Sleep  ${state.sleepHours} h")
        Text("⚖️ Weight  ${state.weightKg} kg")
        Text("Distance today  ${"%.1f".format(state.distanceKm)} km")
        // Production: heart-rate & weight line charts (Compose Canvas),
        // BMI calculator and guided-breathing animation live here.
    }
}

@Composable
fun ChallengesScreen(state: PulseFitUiState, viewModel: PulseFitViewModel) {
    Column(verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Text("🔥 ${state.streakDays}-day streak")
        Button(onClick = { viewModel.checkIn() }, enabled = !state.checkedInToday) {
            Text(if (state.checkedInToday) "✓ Checked in" else "Check in for today")
        }
        Button(onClick = { viewModel.joinChallenge() }, enabled = !state.joinedChallenge) {
            Text(if (state.joinedChallenge) "Joined 100K Steps Week ✓" else "Join 100K Steps Week")
        }
        viewModel.achievements(state).forEach { badge ->
            Text("${badge.icon} ${badge.title} — ${if (badge.unlocked) "unlocked" else "locked"}")
        }
    }
}

@Composable
fun ProfileScreen(state: PulseFitUiState, viewModel: PulseFitViewModel) {
    Column(verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Text(state.displayName, style = MaterialTheme.typography.titleLarge)
        Text("Level 8 · ${state.xp} / 4,000 XP")
        state.reminders.forEachIndexed { index, reminder ->
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Column {
                    Text(reminder.title)
                    Text(reminder.schedule, style = MaterialTheme.typography.bodySmall)
                }
                Switch(checked = reminder.enabled, onCheckedChange = { viewModel.toggleReminder(index) })
            }
        }
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Text("🌙 Dark mode")
            Switch(checked = state.darkMode, onCheckedChange = { viewModel.setDarkMode(it) })
        }
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Text("📏 Imperial units")
            Switch(checked = state.imperialUnits, onCheckedChange = { viewModel.setImperialUnits(it) })
        }
        Button(onClick = { viewModel.syncNow() }) { Text("☁️ Sync now") }
    }
}
