# SMS local sign-in

Open a terminal in `C:\Users\haithem\PhpstormProjects\sms` and start the application:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Entry point: [http://127.0.0.1:8000](http://127.0.0.1:8000)

These passwords belong to the local seed data. Pending and disabled accounts cannot sign in.

| Person | Role | Email | Password | Sign-in |
|---|---|---|---|---|
| Super Administrator | Super Administrator | super.admin@example.test | Super-2026 | Allowed |
| School Principal | School Principal | principal@example.test | Principal-2026 | Allowed |
| Sami A. | Administrative Staff | sami.a@example.test | Sami-2026 | Blocked, account pending |
| Financial Staff | Financial Staff | finance@example.test | Finance-2026 | Allowed |
| Nadia K. | Teacher | teacher@example.test | Teacher-2026 | Allowed |
| Yacine H. | Teacher | yacine.h@example.test | Yacine-2026 | Allowed |
| Amina S. | Teacher and Parent/Guardian | amina.s@example.test | Amina-2026 | Allowed, both workspaces |
| Amine B. | Student | amine.b@example.test | Amine-2026 | Allowed |
| Lina M. | Student | lina.m@example.test | Lina-2026 | Allowed |
| Rania M. | Student | rania.m@example.test | Rania-2026 | Blocked, account disabled |
| Samira B. | Parent/Guardian | samira.b@example.test | Samira-2026 | Allowed |
| Digital Library Manager | Digital Library Manager | library@example.test | Library-2026 | Allowed |
| Unlinked guardian | Parent/Guardian | guardian.unlinked@example.test | Guardian-2026 | Allowed, no linked child |

Account recovery always gives the same response and never shows a password.
