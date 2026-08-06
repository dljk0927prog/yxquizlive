# 🎮 Online Quiz — Live Multiplayer Quiz System

A live multiplayer quiz app built with **PHP, HTML, CSS, JavaScript, and MySQL**. Hosts create rooms and questions; players join with a **6-character room code** or **QR link**, answer under a countdown, and climb a real-time leaderboard. Multilingual UI (English / 中文) with an in-app user manual.

---

## ✨ Features

### 👤 Host accounts & dashboard
Register and log in to manage your quiz rooms. The home dashboard shows room counts by status (waiting / active / finished) and total participants.

### 🏠 Room creation & control
Create a room with a title and get a unique 6-character code. Add, edit, and delete questions; set a per-question time limit (5–300 seconds); start, finish, soft/full reset, or dissolve the room.

### 📱 Join by code or QR
Share the room code, join link, or QR code. Players join with a nickname — no host account required. Extra pasted text in the code field is cleaned automatically.

### 📝 Dynamic questions (2–10 options)
Each question supports **2 to 10** answer choices (A–J). Correct answers score with a **speed bonus**: faster correct answers earn more points within the time limit.

### ⏱️ Live play & leaderboard
Players see a countdown timer per question, submit answers, then view the live leaderboard. Hosts see the waiting-room roster and scores update in near real time via AJAX APIs.

### 🌐 Multilingual UI
Switch between **English** and **中文** from the navbar. Preference is saved in session and cookie. Default language is English.

### 📖 User Manual
Open the in-app **User Manual** for host and player walkthroughs in the current language.

---

## 🏗️ Tech Stack

| Category | Technology |
|---|---|
| 🖥️ Frontend | HTML5, CSS3, JavaScript |
| 🔙 Backend | PHP |
| 🗄️ Database | MySQL (required) |
| 🏠 Local Server | XAMPP (Apache + MySQL) |
| ☁️ Hosting | Shared hosting friendly (e.g. iFastNet / cPanel) |

---

## 📁 Project Structure

```
Online_Quiz/
├── index.php
├── login.php
├── register.php
├── create_room.php
├── room.php
├── join.php
├── quiz.php
├── manual.php
├── config.php
├── style.css
├── database.sql
├── api/
│   ├── create_room_api.php
│   ├── join_room_api.php
│   ├── add_question.php
│   ├── submit_answer.php
│   ├── get_leaderboard.php
│   └── ...
├── includes/
│   ├── footer.php
│   └── join_modal.php
├── lang/
│   ├── i18n.php
│   ├── en.php
│   └── zh.php
├── assets/
│   └── screenshots/
└── README.md
```

---

## ⬇️ Download & Run on Localhost

1. Download this project from GitHub:  
   **[Code → Download ZIP](https://github.com/dljk0927prog/yxquizlive)**  
   or clone:
```bash
git clone https://github.com/dljk0927prog/yxquizlive.git
```
2. Extract the ZIP (if downloaded), then rename the folder to `Online_Quiz`.
3. Put the folder into XAMPP:
```
C:\xampp\htdocs\Online_Quiz\
```
4. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
5. Open phpMyAdmin (`http://localhost/phpmyadmin`), import `database.sql` (creates DB `yxquizlive` and tables).
6. If needed, edit `config.php` (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`).
7. Open your browser and go to:
```
http://localhost/Online_Quiz/
```

That’s it — you can start using the system right away.

> **Default admin:** username `admin` / password `admin123`. Change this in production. If the admin account is missing, open `setup_admin.php` once, then delete that file.  
> **iFastNet / cPanel:** create the database in cPanel first, select it in phpMyAdmin, import `database.sql` (if `CREATE DATABASE` fails, run the table statements only), then set `DB_*` in `config.php` to match your hosting credentials.

---

## 🚀 How to Use the System

### 1) Host — create and run a quiz
1. Register or log in, then open **Create Room** and enter a title.
2. In the room page, add questions (2–10 options each) and set the time limit if needed.
3. Share the **room code**, **QR code**, or join link with players.
4. When everyone is ready, **Start** the game. Watch the live participant list and scores.
5. After the game ends, use **Reset Room** (soft = keep players; full = clear scores/answers) to play again, or **Dissolve Room** to delete it permanently.

### 2) Player — join and answer
1. Open **Join Room** (or scan the QR / open the join link).
2. Enter the 6-character room code and your nickname.
3. When the host starts, answer each question before the timer ends and submit.
4. Check the leaderboard between questions; leave anytime with **Exit Room**.

### 3) Language & manual
- Use **EN / 中文** in the navbar to switch language.  
- Open **Manual** for step-by-step host and player help.

---

## 🖼️ Project Screenshots

| Login | Dashboard |
|---|---|
| ![Login](assets/screenshots/login.png) | ![Dashboard](assets/screenshots/home.png) |

| Room management (QR & questions) | Live quiz |
|---|---|
| ![Room](assets/screenshots/room.png) | ![Quiz](assets/screenshots/quiz.png) |

---

## 🎬 Demo Video

👉 **[Watch Demo Video](https://drive.google.com/file/d/1WRV-ApjQ0OxX-2dSUVibqoPJwtiS0OUL/view?usp=sharing)**

---

## 📺 Demo / Links

| Resource | Link |
|---|---|
| 🎬 Demo Video | [Watch](https://drive.google.com/file/d/1WRV-ApjQ0OxX-2dSUVibqoPJwtiS0OUL/view?usp=sharing) |
| 💻 Local (XAMPP) | `http://localhost/Online_Quiz/` |
| 📦 GitHub Repository | [dljk0927prog/yxquizlive](https://github.com/dljk0927prog/yxquizlive) |

---

## ✅ Quick Test Plan

- [ ] Register a new account and log in
- [ ] Create a room, add a question with 3+ options, share the room code
- [ ] Join from another browser/tab with a nickname (no host login)
- [ ] Start the quiz; answer within the timer; confirm score / leaderboard update
- [ ] Soft reset the room and start again; dissolve a test room
- [ ] Switch language EN ↔ 中文 and open the User Manual

---

## 📄 License / Copyright

Copyright © 2026 Desmond Liew. All Rights Reserved.

---

⭐ If this project helps you, please star the repository!  
✨ Feel free to explore, fork, and improve it.
