# Workload Assessment Analysis

A Laravel 13 web app, with a Flutter companion app, that measures employee workload in FTE and uses an LLM to judge how automatable each activity is, while every number is calculated by code.

**My role:** sole developer, covering architecture, backend, AI integration, web UI, the Flutter app, tests and documentation. I built it as a take-home case study for a job application in about 32 hours (12–14 November 2026, 57 commits).

![Dashboard: 8.2328 of 16.7836 FTE could be reduced through automation](docs/screenshots/web-dashboard.png)

## Highlights

- **The AI judges, the code calculates.** The model returns only a level (high, medium or low), a reason and a recommendation. FTE, savings and every total are computed by code, and the validator rejects any AI summary that contains a digit.
- **AI output that can be trusted.** Responses must match a strict JSON Schema and pass program-side validation, with corrective re-asks when they don't. Transient errors are retried with backoff, a circuit breaker stops runs that cannot succeed, and a SHA-256 response cache means re-running unchanged data makes 0 API calls.
- **Consistent ratings for similar work.** One call groups similar activities across employees and departments, then each group is rated in a single call. Against a reference labelling I wrote by hand, 47 of 60 levels match (78.3%).
- **Security first, zero trust at the application level.** Every route except login requires authentication, and a test enumerates all routes to prove it. The mobile app gets read-only tokens that expire after 8 hours. Spreadsheet text and AI output are treated as untrusted input, and exports are safe from formula injection.
- **Easy to review.** Setup needs only Docker, and there are 231 Laravel tests and 18 Flutter tests. A cached snapshot of a real AI run ships with the seeder, so reviewers can see real AI results without an API key and at zero cost.

**Stack:** PHP 8.4, Laravel 13, SQLite, Laravel Sanctum, Tailwind CSS 4, Chart.js, PhpSpreadsheet, Dompdf, OpenRouter, Flutter 3.50 (Dart 3.14), Docker Compose.

---

## The task

The brief describes a fictional consumer goods company, "PT ABC". Its employees log their work activities, the system turns them into workload in FTE (full-time equivalent), and management wants AI to answer three questions:

1. How does the AI rate each activity's automation potential, and why?
2. How much workload could automation remove?
3. What should be automated first, per employee, per department and for the whole company?

The required features were a demo login, Excel import of a dataset I had to create myself (at least 50 activities, 10 employees and 3 departments, some deliberately similar), per-activity AI analysis, AI conclusions with estimated FTE reduction and priorities, a dashboard, grouping of similar activities, and PDF, Excel and `results.json` exports. The AI output had to be structured, validated and consistent for similar activities. The system also had to survive API failures, retry, and cache results so unchanged data is never analysed twice. A Flutter app reading the Laravel API was a bonus.

## Screenshots

The interface is in Indonesian, the language of the brief.

| Activity detail: the AI rating next to the FTE calculation | Similar activities grouped across departments |
|---|---|
| ![Activity detail page for ACT-0001](docs/screenshots/web-activity-detail.png) | ![Groups page with total FTE and potential savings per group](docs/screenshots/web-groups.png) |
| **AI analysis: three stages; this run served all 56 steps from the cache** | **Flutter app (Android): dashboard and activity detail** |
| ![AI analysis page with run history](docs/screenshots/web-analysis.png) | <img src="docs/screenshots/mobile-dashboard.png" alt="Flutter dashboard" width="48%"> <img src="docs/screenshots/mobile-activity.png" alt="Flutter activity detail" width="48%"> |

---

## How it works

### Architecture

```mermaid
flowchart LR
    browser(["Browser"]) -->|"session login"| web
    phone(["Flutter Android app"]) -->|"/api/v1, read-only token"| web
    subgraph docker ["Docker Compose (bound to 127.0.0.1)"]
        web["Laravel 13 web app<br/>import, dashboard, exports, API"]
        worker["Queue worker<br/>runs the analysis job"]
        db[("SQLite<br/>data, job queue,<br/>AI response cache")]
        web -->|"queue an analysis run"| db
        worker -->|"take the job, read data,<br/>write results"| db
    end
    worker -->|"cache miss only"| openrouter["OpenRouter API<br/>deepseek-v4.1-flash-1017"]
```

The analysis runs in a queue worker, so the website stays usable while it runs. Only one run can be active at a time: starting a run and importing share a lock.

### Pipeline

```
Excel ─► import + validation ─► FTE per activity ..................................... code
      ─► Stage A  group similar activities (1 call for the whole dataset) ............. AI
      ─► Stage B  rate each group: level, reason, recommendation ...................... AI
      ─► FTE savings = FTE × saving rate for the level ................................ code
      ─► Stage C  conclusions per employee, department and company ... AI writes, code supplies the numbers
      ─► dashboard, PDF / Excel / results.json, API
```

Import and analysis are separate steps on purpose. Stage A groups activities from **all** the data at once, so similar activities from different files land in the same group, and importing several files does not trigger several paid runs. You import everything first, then start one analysis.

The orchestration lives in [`AnalysisRunner.php`](web/app/Services/Analysis/AnalysisRunner.php).

### FTE formula

```
annual_minutes        = volume × duration_minutes × occurrences_per_year
                        (daily = 250 work days, weekly = 50 work weeks, monthly = 12 months)
FTE                   = annual_minutes ÷ 120,000      (250 days × 480 minutes = one full-time year)
estimated_fte_saving  = FTE × saving_rate[level]      (high 70%, medium 40%, low 10%)
```

**Example, ACT-0001** (entering supplier invoices): 7 invoices × 10 minutes, daily, gives 7 × 10 × 250 = 17,500 minutes a year. 17,500 ÷ 120,000 = **0.1458 FTE**. The AI rated it high, so the saving is 0.1458 × 70% = **0.1021 FTE**.

- The formula is in [`FteCalculator.php`](web/app/Services/Workload/FteCalculator.php), and the saving per level in [`AutomationLevel.php`](web/app/Enums/AutomationLevel.php).
- All assumptions (minutes per day, work days, saving rates) are configured in [`config/workload.php`](web/config/workload.php).
- Numbers are stored unrounded and rounded to 4 decimals only for display and export, so totals are summed from unrounded values.
- Savings are computed when read, not stored, so they always follow the latest volume and level.

### High, medium and low

| Level | Main traits | Typical solution | FTE saving assumed |
|---|---|---|---|
| **High** | Repetitive, clear rules, structured or digitisable data, almost no human decisions. | RPA, OCR, system integration, automated reports, data-driven chatbots. | **70%** |
| **Medium** | Some steps can be automated, but people still check results, handle exceptions or approve. | AI-drafted documents or recommendations, digital approval flows. | **40%** |
| **Low** | The core is judgement, negotiation, empathy, relationships, creativity or physical presence. | Small helpers such as scheduling or automatic meeting notes. | **10%** |

The rates are deliberately neither 100% nor 0%: high-level automation still needs supervision and exception handling, and low-level work can still use small tools. The rubric the model receives is in [`resources/prompts/analysis.md`](web/resources/prompts/analysis.md).

### AI model and prompts

- **Provider and model:** OpenRouter with a pinned model version, `deepseek/deepseek-v4.1-flash-1017`. I chose it because it supports structured output (JSON Schema), `seed` and `temperature`, and it is fast and cheap.
- **Every request uses:**
  - `response_format` of type `json_schema` with `strict: true`;
  - `temperature` 0 and a fixed `seed`;
  - reasoning ("thinking") mode turned off, for speed and cost;
  - `provider.require_parameters: true`, so only providers that support all of the above are used;
  - `provider.data_collection: "deny"`, so only providers that do not store or train on the data are used.
- **Prompts live in separate files:** [`grouping.md`](web/resources/prompts/grouping.md), [`analysis.md`](web/resources/prompts/analysis.md) and [`conclusion.md`](web/resources/prompts/conclusion.md), each with a JSON Schema in [`resources/prompts/schemas/`](web/resources/prompts/schemas/).
- **Prompt versioning:** the version is the first 12 characters of the SHA-256 of the prompt and its schema ([`Prompt.php`](web/app/Services/Ai/Prompt.php)). Any edit creates a new version, and old cached answers stop being used.

The client is [`OpenRouterClient.php`](web/app/Services/Ai/OpenRouterClient.php).

### Validation, retry and cache

**Every AI answer is validated by code before use** ([`app/Services/Ai/Validation/`](web/app/Services/Ai/Validation/)):

- every activity lands in exactly one group and is rated exactly once, with no unknown codes;
- the level is only high, medium or low;
- reasons and recommendations have sensible lengths;
- priorities may only use codes that were provided;
- conclusion summaries may not contain numbers, because numbers belong to the code.

An invalid answer is sent back to the model with the list of errors, at most twice.

**Transient failures** (connection errors, 408, 429, 5xx) are retried 3 times after 10, 30 and 60 seconds, and a `Retry-After` header is respected. **Permanent failures** (bad key, no credit, unknown model) are not retried.

**Circuit breaker.** If a failure affects every call, or 3 steps fail in a row, the remaining steps are skipped so the user does not wait for nothing. One failed group, for example one blocked by moderation, does not stop the others.

**Cache.** The key is the SHA-256 of the stage, model, prompt version and input data. Only valid answers are stored, and cached answers are validated again before use. The logic is in [`AiGateway.php`](web/app/Services/Ai/AiGateway.php).

| What changed | AI calls on the next run |
|---|---|
| Nothing | 0 |
| The volume of one activity | No new ratings; only the conclusions whose numbers changed |
| The description of one activity | Grouping, the affected group, and the affected conclusions |

### Consistency for similar activities

1. Grouping is a single call, so the model sees every activity at once.
2. Rating is per group, so similar activities are rated together in one answer.
3. Temperature 0, a fixed seed, a pinned model version and the cache keep results stable.
4. Groups whose members still received different levels are flagged on the Groups page.

### Evaluation against reference labels

`php artisan workload:evaluate` compares the AI results with reference labels I wrote for the sample dataset ([`label-acuan.json`](web/database/data/label-acuan.json), explained in [`docs/dataset/label-acuan.md`](docs/dataset/label-acuan.md)). Results of the real run:

| Measure | Result |
|---|---|
| Levels that match | 47 of 60 (78.3%) |
| Twin groups found intact | 9 of 13 |
| Number of groups, AI vs. reference | 30 vs. 32 |

Almost every mismatch sits on the medium/high boundary. For example, the AI rates archiving and routine emails as high, where the reference says medium. The four twin groups the AI split apart have different automation solutions, which is what the grouping prompt asks for.

---

## Outputs

- **`results.json`** has the format the brief asked for: `{"activities": [...]}` with `activity_id`, `automation_level`, `reason`, `recommendation`, `group_id`, `fte`, `estimated_fte_saving` and `status`, sorted by `activity_id`. Activities that have not been analysed successfully get `null` for the AI fields and the saving. The file is always generated by the app ([`ResultsExporter.php`](web/app/Services/Reporting/ResultsExporter.php)), never written by hand.
- **Excel report:** four sheets (activities, groups, employees, departments), including conclusions and priorities. Text that starts with `=`, `+`, `-` or `@` gets a quote prefix, so it is never run as a formula.
- **PDF report:** summary and company conclusion, a department comparison chart, priority groups, department conclusions, an employee table, and an activity appendix capped at 300 rows (the full list is in the Excel report). The PDF renderer cannot fetch remote URLs, run PHP or JavaScript, or read files outside its template folder.

## Mobile app and API

The Flutter app in [`mobile/`](mobile/) is read-only: it shows the dashboard, activities, groups, and conclusions per department and employee. Importing, analysis and exports stay on the website. Its token sits in the device's secure storage (Android Keystore), and builds other than the demo build require HTTPS. Setup and the emulator guide are in [`mobile/README.md`](mobile/README.md).

The API lives under `/api/v1` and always answers in JSON:

| Endpoint | Purpose |
|---|---|
| `POST /login` | Returns a token with only the `read` ability, valid for 8 hours. Limited to 5 attempts per email and IP. |
| `POST /logout` | Revokes the current token. |
| `GET /me`, `GET /dashboard` | The current user; totals, level distribution, department comparison, top groups and the company conclusion. |
| `GET /activities`, `GET /activities/{code}` | Filter by department, level, status, group or text; detail includes reason, recommendation, model and prompt version. |
| `GET /groups`, `GET /groups/{code}` | Groups and their members. |
| `GET /departments`, `GET /departments/{id}` | Figures, conclusion, priorities and employees. |
| `GET /employees`, `GET /employees/{code}` | Figures, conclusion, priorities and activities. |

## Security

Zero trust (NIST SP 800-207) is applied **at the application level**, plus one rule specific to AI apps: spreadsheet content and AI answers are untrusted input too. Each application-level control below is covered by automated tests. The container settings live in [`compose.yaml`](compose.yaml) and the [`Dockerfile`](docker/php/Dockerfile).

| Threat | Control |
|---|---|
| **Unauthenticated access** | Every page and endpoint except login requires a session or token. A test walks every registered route, so a new route that forgets protection fails the build. |
| **Prompt injection from spreadsheet text** | Data goes in a separate `<data>` block with `<` and `>` escaped, so spreadsheet text cannot close the block. The prompts tell the model to treat it as data, and strict schemas allow only three levels. |
| **XSS through AI output** | Blade escaping, `textContent` in JavaScript, and a Content-Security-Policy that allows only same-origin scripts with a per-request nonce. |
| **Malicious uploads** | Only `.xlsx`, at most 2 MB and 2,000 rows. A zip-bomb check reads the uncompressed size, formula cells are rejected, IDs may contain only safe characters, and the uploaded file is deleted after processing. |
| **Formula injection in exports** | Excel cells are written as text, with a quote prefix on risky values. |
| **Brute force and AI cost abuse** | Login limits per email and IP and per IP. Starting an analysis is limited to 3 times a minute, with a lock so only one run is active. |
| **Leaked secrets or data** | The API key lives only in `.env`, never in logs, errors or the database. Employee names are never sent to the AI, and OpenRouter requests deny data collection. |
| **Excess privilege** | Mobile tokens can only read, expire and can be revoked. Containers run as a non-root user, and the port is bound to `127.0.0.1`. |
| **Repudiation** | A security log records logins, failed and locked logins, imports, analysis runs, exports, and token creation and revocation. |

**Left out on purpose:** local HTTPS (self-signed certificates get in the way of local and emulator use; production needs HTTPS in front of the app), certificate pinning in Flutter, and two-factor authentication or roles, because there is a single demo user.

## Tests

| Suite | Tests | Covers |
|---|---|---|
| Laravel (PHPUnit) | 231 | FTE formula against reference numbers; import, malicious files and cross-file conflicts; AI client, validators, retry, cache and circuit breaker; the full analysis flow with a fake AI that answers according to the request; every page, export and API endpoint; security controls. |
| Flutter | 18 | API client, token storage, screen flows against a fake server, and shared wording and number formats with the website. `flutter analyze` reports no issues. |

The tests **never** call the real AI API: every call is faked with `Http::fake`, so running them costs nothing.

```bash
docker compose exec app php artisan test
cd mobile && flutter test && flutter analyze
```

---

## Run it locally

**Requirements:** Docker Desktop with Docker Compose. You don't need PHP, Composer or Node on your machine, because everything runs in containers. An AI API key is **not** needed to try the app.

From the project root:

```bash
docker compose build
docker compose run --rm app composer install
docker compose run --rm app php -r "file_exists('.env') || copy('.env.example', '.env');"
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate --seed
docker compose run --rm node install
docker compose run --rm node run build
docker compose up -d app worker
```

Wait a few seconds for the server to start, open http://localhost:8000 and sign in with the local demo account created by the seeder:

| Email | Password |
|---|---|
| `demo@ptabc.test` | `Demo#2026!` |

The seeder does not create this account when `APP_ENV=production`. All configuration lives in [`web/.env.example`](web/.env.example).

**From an empty database to AI results:**

1. **Import:** open **Impor data** and click **Gunakan dataset contoh** (use the sample dataset: 60 activities, 20 employees, 4 departments).
2. **Analyse:** open **Analisis AI** and click **Jalankan analisis AI** (the same button is on the dashboard). Progress updates on its own until it shows "Selesai" (done).
3. Browse **Aktivitas**, **Grup**, **Departemen** and **Karyawan** (activities, groups, departments, employees).
4. Download `results.json`, Excel and PDF from **Ekspor laporan** (export reports).

**AI results without an API key.** The answers from a real run (model `deepseek/deepseek-v4.1-flash-1017`, 13 November 2026) ship as a cache snapshot in [`ai-cache-snapshot.json`](web/database/data/ai-cache-snapshot.json), which the seeder loads. After the sample dataset is imported, the analysis takes every answer from the cache: 0 API calls, no cost, no key. This also shows that the cache works.

### Using your own API key (optional)

1. Set `OPENROUTER_API_KEY=...` in `web/.env`, then run `docker compose restart app worker`. The web server and the worker read `.env` only at startup.
2. To analyse from scratch, clear the cache first:
   ```bash
   docker compose exec app php artisan tinker --execute "App\Models\AiCacheEntry::query()->delete();"
   ```
3. A full run on the sample dataset is 56 calls (1 grouping, 30 group ratings, 25 conclusions). The recorded run used about 52,000 input and 15,000 output tokens.
4. You can also run the analysis from the terminal, without the worker: `docker compose exec app php artisan workload:analyze`.
5. **Retry demo:** set `AI_SIMULATE_FAILURE_RATE=0.3` in `web/.env` and restart the worker. About 30% of calls then fail on purpose with a transient error, so the retries become visible. The simulation applies only to real API calls, so clear the cache first.

Other commands: `workload:evaluate` (accuracy against the reference labels), `workload:export-results` (writes `results.json` to `web/storage/app/private/exports/`) and `workload:export-ai-cache` (writes a new cache snapshot).

## Known limitations

- **Grouping uses one AI call for all activities.** That is tested with 60 activities. With hundreds or more, the answer may exceed the model's output limit; the run then stops with a clear message.
- **The web server and worker read code and `.env` only at startup.** After changing PHP code, views or `.env`, run `docker compose restart app worker`. This is deliberate: on Windows every file check through the Docker mount is slow, so the server uses OPcache without revalidation, cached config and compiled views. Details are in [`docker/php/serve.sh`](docker/php/serve.sh).
- **Changing model settings** such as reasoning mode or `seed` does not invalidate the cache. Clear it to re-analyse.
- **A change in letter case or spacing** in a name or description still triggers a new AI call, even though the previous rating is kept.
- **Only `.xlsx` files** are supported, with a single demo user and no roles.
- **IDs are case-sensitive:** `act-0001` and `ACT-0001` are two different activities, so `results.json` uses IDs exactly as they appear in the file.
- **After "replace all data", department IDs change,** so old links such as `/departments/3` must be reopened from the list. Activities, employees and groups use codes, so their links stay valid.

## Project structure

```
compose.yaml, docker/       Docker setup (PHP 8.4, non-root user, queue worker, fast dev server in serve.sh)
web/                        Laravel 13 application
  app/Services/Ai/          OpenRouter client, gateway (cache + retry), answer validators
  app/Services/Analysis/    Three-stage runner, conclusion facts, run starter
  app/Services/Import/      .xlsx reader, validator, importer
  app/Services/Workload/    FTE calculator
  app/Services/Reporting/   Totals, results.json, Excel, PDF
  resources/prompts/        AI prompts and their JSON Schemas
  database/data/            Sample dataset, reference labels, AI cache snapshot
  tests/                    PHPUnit tests
mobile/                     Flutter (Android) app that reads the Laravel API
docs/erd/                   Database ERD (PNG and Mermaid source)
docs/dataset/               Sample dataset and reference labels
docs/screenshots/           Screenshots used in this README
```

- **ERD:** [`docs/erd/erd.png`](docs/erd/erd.png), with its Mermaid source in [`docs/erd/erd.mmd`](docs/erd/erd.mmd).
- **Sample dataset:** [`workload_assessment_dataset.xlsx`](docs/dataset/workload_assessment_dataset.xlsx), 60 activities from 20 fictional employees in Finance, Sales, Purchasing and HR. The app's copy is in [`web/database/data/`](web/database/data/).

## Author

**Obietama Ilham Rafsanjani**

- GitHub: [github.com/obietamawork](https://github.com/obietamawork)
- LinkedIn: [linkedin.com/in/obietama-ilham-rafsanjani-53bba31b8](https://www.linkedin.com/in/obietama-ilham-rafsanjani-53bba31b8)
