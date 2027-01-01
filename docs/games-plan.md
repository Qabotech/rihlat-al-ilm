# Rihlat Games: a separate Laravel + Vue web app (Flash Anzan first)

## Shape
- A new Laravel 11 + Vue 3 project at `/root/rihlat-games`, with its own git repo. It's served at games.rihlat-al-ilm.com from your Strato VPS.
- It shares the main app's database: the same `users`, `students`, `subscriptions`, `teacher_profiles`, `legal_acceptances` and `personal_access_tokens`. It treats those tables as read-only and never migrates them.
- The games project owns only its own tables and migrations: games, game_levels, game_sessions, game_participants, game_student_levels and game_teacher_settings.
- Login is shared, with no new login screen. Both apps use the same APP_KEY, the database session driver, the same session cookie name and `SESSION_DOMAIN=.rihlat-al-ilm.com`. Sanctum then accepts the main app's session cookie, and bearer tokens for the WebView work because the token table is shared.
- Anyone not logged in is redirected to the main app's /login?redirect=games, which sends them back afterwards. A small change in the main app adds a "Games" link to the student and teacher nav and accepts that redirect.
- Gates are copied from the main app with a note to keep them in step: EnsureStudentSubscribed, EnsureTeacherSubscribed, EnsureTermsAccepted, SetLocale and SetTimezone. So are the read-only User, Student, Subscription and TeacherProfile models.
- In dev both apps point at the main app's `database/database.sqlite`.

## Game rules (your answers)
- Each student has a level for each game (`game_student_levels`), and the teacher raises or lowers it.
- The teacher sets rules per game (N, D, T, gap, answer seconds, show-correctness default). Precedence: game default < level preset < teacher rules < round overrides.
- Digits are always Latin, 0123, in both languages. The play screen uses dir="ltr" even inside the RTL UI.
- The teacher sees answers live, with correctness hidden until the round ends (toggle per round). Invites go to picked students or all.
- The server generates practice numbers as well, and every practice and classroom round is saved. The teacher sees each student's full history and what they answered.
- A live-round banner shows anywhere in the games app. The main app's notification bell links to it.

## Realtime
- Reverb runs inside the games project, under Supervisor on the Strato VPS, with Nginx proxying wss on the games host. A queue worker runs too.
- Channels: private game-session.{id}, teacher.{id} and student.{userId}.
- Teacher polling is the fallback if Reverb is down.

## Build order (one commit per step in each repo, no co-author trailer)
1. Scaffold rihlat-games with Laravel 11, Sanctum, Reverb, Vite, Vue, Pinia, Tailwind, vue-i18n and the main app's fonts.
2. Shared DB connection, read-only models, copied gates, shared-session auth and the /api/me check.
3. Game tables, models, factories. `Services/Games`: GameContract, GameEngine registry, FlashAnzanGame, config resolution.
4. Student API and teacher API with Form Requests, policies (scoped by students.teacher_id) and broadcast events.
5. Vue: the `games/index.js` registry, FlashAnzan.vue (flash, keypad, reveal), student pages, and teacher pages (dashboard, rules and setup, live view, history, levels admin).
6. Seeders, feature tests, README (adding a game, the live session, Strato deploy: Nginx, Supervisor, shared .env keys).
7. Main app: the Games nav link and login redirect support.
