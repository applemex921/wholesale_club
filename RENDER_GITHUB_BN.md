# GitHub + Render এ সাইট লাইভ করা (ধাপে ধাপে)

এই প্রজেক্টে লাইভ করার জন্য যা আছে:
- `Dockerfile` : Render এই ফাইল দেখে PHP 8.2 + Apache দিয়ে সাইট বানায়।
- `docker/start.sh` : সাইট চালু হলে ডাটাবেস (sqlite), প্রথমবার ডেমো ডাটা, প্রতি মিনিটে অটো কাজ।
- `.dockerignore` : .env, vendor ইত্যাদি Docker এ যায় না।
- `render.yaml` : Render কে বলে "Docker দিয়ে চালাও, Free প্ল্যান, Singapore, main branch"।
- `.gitignore` : .env আর vendor GitHub এ যায় না (পাসওয়ার্ড/key নিরাপদ)।

`npm run build` চালাবেন না। ডিজাইনের ফাইল (public/build) জিপেই তৈরি করা আছে।

## ১. GitHub এ পাঠানো
VS Code এ এই ফোল্ডার খুলে Terminal এ (প্রতিটা লাইন আলাদা করে Enter):
```
git init
git branch -M main
git add .
git commit -m "Wholesale Club v5.1"
git remote add origin https://applemex921@github.com/applemex921/wholesale_club.git
git push -u -f origin main
```

## ২. Render এ লাইভ
1. render.com > **New +** > **Blueprint**
2. `wholesale_club` repo বেছে নিন > Branch `main` > **Apply / Deploy Blueprint**
3. ৫–১০ মিনিট পর Dashboard এ `wholesale-club` service খুলুন। উপরে `https://wholesale-club-xxxx.onrender.com` লিংক = লাইভ সাইট।

Admin: 01711111111 / admin12345

## জানা কথা (Free প্ল্যান)
- ১৫ মিনিট কেউ না ঢুকলে ঘুমিয়ে যায়, পরের বার খুলতে ৩০–৫০ সেকেন্ড লাগে।
- নতুন deploy বা restart হলে ডাটাবেস আবার ডেমো অবস্থায় ফিরে যায়। স্থায়ী ডাটার জন্য পরে MySQL যোগ করতে হবে।
- এরপর কোড বদলালে শুধু `git add .`, `git commit -m "..."`, `git push` দিলেই Render নিজে আবার deploy করবে।
