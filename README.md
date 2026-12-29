# Registration-management
this will help the people to register for the given registration to do some regitration for them 

## Project Structure

```text
├── Dockerfile          # PHP 8.2 + Apache container configuration for Render
├── .dockerignore       # Excludes git/local env files from Docker builds
├── render.yaml         # Render Blueprint configuration
└── StudentRegistration/
    ├── index.html      # Registration portal form & optional API Key Mode UI
    ├── style.css       # Responsive blue-and-white theme and print styles
    ├── script.js       # JavaScript & jQuery client-side validation + AJAX API mode
    ├── process.php     # Form submission handler & Student Profile Card result page
    ├── api.php         # JSON API endpoint protected by X-API-Key authentication
    ├── config.php      # Environment loader (.env), API key verification & helpers
    ├── .htaccess       # Blocks direct web access to dotfiles (.env) & indexes
    └── .env.example    # Template for configuring REGISTRATION_API_KEY locally
```

## How to Run Locally (XAMPP)

1. Copy the `StudentRegistration/` folder into `C:\xampp\htdocs\StudentRegistration`.
2. Start **Apache** in the XAMPP Control Panel.
3. Open `http://localhost/StudentRegistration/` in your browser.

## API Key Setup (Optional JSON API Mode)

Real API keys are excluded by `.gitignore` and never committed to GitHub. To enable `api.php` and the **Submit via API (JSON)** button:

1. Copy `StudentRegistration/.env.example` to `StudentRegistration/.env`.
2. Set your secret key inside `StudentRegistration/.env`:
   ```env
   REGISTRATION_API_KEY=your-chosen-local-key
   ```
3. Enter that key in **Section 4 (API Key Mode)** or send it in the `X-API-Key` HTTP header when calling `POST /StudentRegistration/api.php`.

## How to Deploy on Render

1. Create or sign in to [Render](https://dashboard.render.com) with GitHub.
2. Click **New +** → **Web Service** (or **Blueprint** using `render.yaml`).
3. Connect this repository (`main` branch) and set **Language** to **Docker**.
4. Under **Environment Variables**, add `REGISTRATION_API_KEY` with your chosen secret key.
5. Click **Create Web Service** and open your live `.onrender.com` URL once the status becomes **Live**.


