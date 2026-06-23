# UI_TEXT.md — Standard UI Text (English)

> All text visible to users in the application must follow this guide.
> Applies to: Flutter mobile app + Laravel web dashboard.
> Code comments, variable names, and file names are NOT covered here — see NAMING.md.

---

## 📌 General Rules

- **Sentence case** for all UI text: "Save data" not "Save Data"
- **Active voice**: "Save changes" not "Changes saved by user"
- **Be specific**: "Machine number is required" not "Error occurred"
- **No filler words**: "Select machine" not "Please select the machine"
- Error messages must say what went wrong AND how to fix it

---

## 🔐 Auth Screens

### Login Screen

| Element                     | Text                                       |
| --------------------------- | ------------------------------------------ |
| Page title                  | Extrusion Monitor                          |
| Subtitle                    | Sign in to your account                    |
| Operator number field label | Operator number                            |
| Operator number placeholder | Enter your operator number                 |
| Password field label        | Password                                   |
| Password placeholder        | Enter your password                        |
| Submit button               | Sign in                                    |
| Loading button              | Signing in...                              |
| Error — wrong credentials   | Invalid operator number or password        |
| Error — too many attempts   | Too many attempts. Try again in 60 seconds |
| Error — server              | Unable to connect. Check your connection   |

### Session Lock Screen

| Element              | Text                            |
| -------------------- | ------------------------------- |
| Title                | Session Locked                  |
| Subtitle             | Enter your password to continue |
| Password field label | Password                        |
| Submit button        | Unlock                          |
| Loading button       | Verifying...                    |
| Error                | Incorrect password. Try again   |
| Logout link          | Sign out instead                |

---

## 🏠 Home / Dashboard

### Machine Status Cards

| Element                | Text          |
| ---------------------- | ------------- |
| Status badge — running | ONLINE        |
| Status badge — stopped | OFFLINE       |
| Status badge — no data | NO DATA       |
| Label — last updated   | Last updated  |
| Label — operator       | Operator      |
| Label — shift          | Shift         |
| Label — output         | Output        |
| Label — yield          | Yield         |
| Label — BUR            | BUR           |
| Label — RPM            | RPM           |
| Label — line speed     | Line speed    |
| Label — blower         | Blower        |
| Off note label         | Downtime note |

### Shift Values

| Value   | Text          |
| ------- | ------------- |
| Shift 1 | Morning shift |
| Shift 2 | Night shift   |

---

## 📋 Operator Form

### Machine Selection

| Element                        | Text                                                     |
| ------------------------------ | -------------------------------------------------------- |
| Section title                  | Machine Setup                                            |
| Operator field label           | Operator                                                 |
| Operator placeholder           | Select operator                                          |
| Shift field label              | Shift                                                    |
| Shift placeholder              | Select shift                                             |
| Machine field label            | Machine                                                  |
| Machine placeholder            | Select machine                                           |
| Machine not configured warning | This machine has not been configured yet. Contact admin. |
| IoT mode badge                 | AUTO — IoT sensor active                                 |

### Machine Status Toggle

| Element                 | Text                                                |
| ----------------------- | --------------------------------------------------- |
| Toggle label            | Machine status                                      |
| Status ON               | Running                                             |
| Status OFF              | Stopped                                             |
| Off note label          | Downtime reason                                     |
| Off note placeholder    | Describe why the machine is stopped                 |
| Off note required error | Downtime reason is required when machine is stopped |

### Product Selection

| Element          | Text           |
| ---------------- | -------------- |
| Section title    | Product        |
| Item field label | Item name      |
| Item placeholder | Select product |
| Layer label      | Layers         |
| Density label    | Density        |
| Thickness label  | Thickness      |
| Width label      | Width          |

### Parameter Input

| Element                   | Text                                |
| ------------------------- | ----------------------------------- |
| Section title             | Machine Parameters                  |
| RPM field label           | RPM                                 |
| RPM placeholder           | Enter RPM value                     |
| RPM capacity label        | RPM capacity                        |
| Line speed field label    | Line speed (m/min)                  |
| Line speed placeholder    | Enter line speed                    |
| Line speed capacity label | Speed capacity                      |
| Blower field label        | Blower (Hz)                         |
| Blower placeholder        | Enter blower frequency              |
| Blower capacity label     | Blower capacity                     |
| Stabilizer field label    | Stabilizer size (mm)                |
| Stabilizer placeholder    | Leave empty to use die head default |
| IoT field hint            | Auto-filled by IoT sensor           |

### Heater Input

| Element                 | Text         |
| ----------------------- | ------------ |
| Section title           | Heater Zones |
| Temperature placeholder | Temp (°C)    |

### Calculation Results

| Element                  | Text                                          |
| ------------------------ | --------------------------------------------- |
| Section title            | Calculated Results                            |
| Output label             | Output                                        |
| Output unit              | Kg/Hr                                         |
| Yield label              | Yield                                         |
| BUR label                | BUR                                           |
| Not available            | —                                             |
| Error — division by zero | Cannot calculate (check RPM / die head value) |

### Submit

| Element            | Text                                  |
| ------------------ | ------------------------------------- |
| Submit button      | Save data                             |
| Loading button     | Saving...                             |
| Success message    | Data saved successfully               |
| Error — network    | Failed to save. Data queued for retry |
| Error — validation | Please check all required fields      |
| Offline badge      | Offline — {n} record(s) pending       |

---

## 📊 Engineering / Yield Chart

| Element                | Text                               |
| ---------------------- | ---------------------------------- |
| Page title             | Engineering                        |
| Machine selector label | Select machine                     |
| Chart title            | Yield over time                    |
| Chart empty            | No data available for this machine |
| Chart skip note        | Offline periods are not shown      |
| Y-axis label           | Yield                              |
| X-axis label           | Time                               |
| Average label          | Avg yield                          |

---

## 📜 History

| Element              | Text                                     |
| -------------------- | ---------------------------------------- |
| Page title           | History                                  |
| Filter — date from   | From                                     |
| Filter — date to     | To                                       |
| Filter — machine     | Machine                                  |
| Filter — shift       | Shift                                    |
| Filter — all shifts  | All shifts                               |
| Apply filter button  | Apply                                    |
| Reset filter button  | Reset                                    |
| Export PDF button    | Export PDF                               |
| Export Excel button  | Export Excel                             |
| Export limit warning | Maximum export range is 31 days          |
| Empty state          | No records found for the selected period |
| Column — machine     | Machine                                  |
| Column — operator    | Operator                                 |
| Column — product     | Product                                  |
| Column — shift       | Shift                                    |
| Column — status      | Status                                   |
| Column — output      | Output (Kg/Hr)                           |
| Column — yield       | Yield                                    |
| Column — BUR         | BUR                                      |
| Column — time        | Recorded at                              |
| Column — note        | Downtime note                            |

---

## ⚙️ Settings

### Machine Management

| Element                    | Text                                                                |
| -------------------------- | ------------------------------------------------------------------- |
| Page title                 | Settings                                                            |
| Section — machines         | Machines                                                            |
| Add machine button         | Add machine                                                         |
| Machine number label       | Machine number                                                      |
| Machine number placeholder | e.g. A1, B2                                                         |
| Max RPM label              | Max RPM                                                             |
| Max speed label            | Max line speed                                                      |
| Max blower label           | Max blower (Hz)                                                     |
| Die head label             | Die head size (mm)                                                  |
| Input mode label           | Input mode                                                          |
| Input mode — manual        | Manual input                                                        |
| Input mode — iot           | IoT sensor                                                          |
| Active toggle label        | Active                                                              |
| Save button                | Save changes                                                        |
| Deactivate button          | Deactivate                                                          |
| Deactivate confirm         | Deactivate this machine? All heater zones will also be deactivated. |

### Heater Configuration

| Element               | Text                                        |
| --------------------- | ------------------------------------------- |
| Page title            | Heater zones — {machine}                    |
| Add zone button       | Add zone                                    |
| Zone name label       | Zone name                                   |
| Zone name placeholder | Select zone (C1, C2, AD, etc.)              |
| Order label           | Display order                               |
| Active toggle label   | Active                                      |
| Save button           | Save                                        |
| Empty state           | No heater zones configured for this machine |

### IoT Device Token

| Element             | Text                                                      |
| ------------------- | --------------------------------------------------------- |
| Page title          | IoT configuration — {machine}                             |
| Token section title | Device token                                              |
| Generate button     | Generate token                                            |
| Regenerate button   | Regenerate token                                          |
| Revoke button       | Revoke token                                              |
| Token warning       | Copy this token now. It will not be shown again.          |
| Token copied        | Token copied to clipboard                                 |
| No token            | No active token. Generate one to connect an ESP32 device. |
| Last used label     | Last used                                                 |
| Never used          | Never used                                                |

### Display Settings (Web only)

| Element               | Text                                                    |
| --------------------- | ------------------------------------------------------- |
| Page title            | Display configuration                                   |
| Columns label         | Grid columns                                            |
| Interval label        | Slide interval (seconds)                                |
| Auto slide label      | Auto slide                                              |
| Public access label   | Public access                                           |
| Generate token button | Generate display URL                                    |
| Copy URL button       | Copy URL                                                |
| URL copied            | URL copied to clipboard                                 |
| Disable warning       | Disabling public access will invalidate the current URL |

---

## 📦 Product Management

| Element               | Text               |
| --------------------- | ------------------ |
| Page title            | Products           |
| Add button            | Add product        |
| Edit button           | Edit               |
| Deactivate button     | Deactivate         |
| Item name label       | Item name          |
| Item name placeholder | Enter product name |
| Layer label           | Layers             |
| Density label         | Density (g/cm³)    |
| Thickness label       | Thickness (µm)     |
| Width label           | Width (mm)         |
| Save button           | Save product       |
| Empty state           | No products found  |

---

## 👥 User Management

| Element                     | Text                                                          |
| --------------------------- | ------------------------------------------------------------- |
| Page title                  | Users                                                         |
| Add button                  | Add operator                                                  |
| Name label                  | Full name                                                     |
| Name placeholder            | Enter full name                                               |
| Operator number label       | Operator number                                               |
| Operator number placeholder | e.g. 001, 849, 1386                                           |
| Role label                  | Role                                                          |
| Role — admin                | Admin                                                         |
| Role — operator             | Operator                                                      |
| Date joined label           | Date joined                                                   |
| Working duration label      | Working duration                                              |
| Password label              | Password                                                      |
| Password placeholder        | Min. 6 characters (default: ext123)                           |
| Reset password button       | Reset password                                                |
| Deactivate button           | Deactivate                                                    |
| Delete button               | Delete                                                        |
| Delete confirm              | Delete this user? This cannot be undone.                      |
| Delete error                | Cannot delete user with existing records. Deactivate instead. |
| Save button                 | Save                                                          |
| Active badge                | Active                                                        |
| Inactive badge              | Inactive                                                      |

---

## 🖥️ Preview / Wall Display (Web only)

| Element                | Text            |
| ---------------------- | --------------- |
| Page title             | Live Preview    |
| Fullscreen button      | Fullscreen      |
| Exit fullscreen button | Exit fullscreen |
| Machine card — online  | ONLINE          |
| Machine card — offline | OFFLINE         |
| Machine card — no data | NO DATA         |
| Chart label            | Yield           |
| Avg yield label        | Avg yield       |

---

## 🔔 General Messages

### Success

| Situation        | Text                                      |
| ---------------- | ----------------------------------------- |
| Data saved       | Data saved successfully                   |
| Settings updated | Settings updated                          |
| User created     | User created successfully                 |
| Password reset   | Password has been reset                   |
| Token generated  | Device token generated                    |
| Token revoked    | Device token revoked                      |
| Export ready     | Export ready. Download will start shortly |

### Error

| Situation       | Text                                           |
| --------------- | ---------------------------------------------- |
| Required field  | This field is required                         |
| Invalid format  | Invalid format                                 |
| Network error   | Connection error. Please try again             |
| Server error    | Something went wrong. Please try again         |
| Session expired | Your session has expired. Please sign in again |
| No permission   | You don't have permission to do this           |
| Not found       | Record not found                               |

### Confirmation Dialogs

| Situation             | Text                                    |
| --------------------- | --------------------------------------- |
| Dialog confirm button | Confirm                                 |
| Dialog cancel button  | Cancel                                  |
| Unsaved changes       | You have unsaved changes. Leave anyway? |
| Leave button          | Leave                                   |
| Stay button           | Stay                                    |

---

## 🧭 Navigation Labels

### Web Sidebar

| Menu      | Text            |
| --------- | --------------- |
| Dashboard | Dashboard       |
| Preview   | Live preview    |
| History   | History         |
| Parameter | Parameter input |
| Settings  | Settings        |
| Products  | Products        |
| Users     | Users           |
| Sign out  | Sign out        |

### Flutter Bottom Nav / Drawer (Admin)

| Menu        | Text        |
| ----------- | ----------- |
| Home        | Home        |
| Engineering | Engineering |
| History     | History     |
| Parameter   | Parameters  |
| Settings    | Settings    |
| Products    | Products    |
| Users       | Users       |
| Sign out    | Sign out    |

### Flutter (Operator)

| Menu     | Text       |
| -------- | ---------- |
| Home     | Home       |
| Profile  | My profile |
| Sign out | Sign out   |

---

_UI_TEXT.md v1.0 — attach this file whenever working on Flutter screens or Laravel Blade views._
