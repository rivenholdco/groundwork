# Groundwork

**A tutor that only knows what you're studying.** Add a PDF or your notes. Groundwork asks questions that test understanding, marks your answers against your own material, and shows you the exact line you missed.

**Live app: https://groundwork-osjt.onrender.com** (no sign-up)

<!-- VIDEO: add the demo video link here -->

![The landing page, with a marked answer next to the headline](docs/images/landing.png)

Built solo for the Edvinci AI Hackathon 2026, problem statement **PS-01** (AI for learning).

## The problem

Re-reading feels like learning, but mostly you just recognise the words. Testing yourself works better, but writing good questions and checking your own answers is slow. A general chatbot can do it, but it answers from the internet, makes things up, and doesn't bring your weak points back next week.

Groundwork is for anyone who studies from their own material: at school, at university or for a certificate. Many students don't study in their first language, so questions and feedback come in English or Bahasa Indonesia, whatever language the material is in.

## Try it in three minutes

**[Open the app](https://groundwork-osjt.onrender.com) → "Open the demo"** gives you a private copy of a processed document with a few answers already marked.

To start from zero, click **"Try it now"** and upload the sample: **[plate-tectonics.pdf](public/samples/plate-tectonics.pdf)** (11 pages).

| Check | How | What you should see |
|---|---|---|
| **1. Answer questions on the sample** | Upload the sample, choose a topic, click **Practise**. Answer some questions well and some badly. | A score, what you got right, what was missing, and a highlighted quote with its page |
| **2. Use your own PDF** | **Add material** with a PDF of up to 60 pages | Topics and questions from your document |
| **3. Ask something that isn't in it** | Type "What is the capital of France?" in **Ask your material** | "This isn't covered in your material." |
| **4. Switch the language** | **EN / ID** in the menu, then practise again | New questions and feedback in that language. Quotes stay in the language of the material. |
| **5. Get one topic wrong twice** | Answer two questions on one topic badly, then go back to the material | The topic is in **Your weak topics**, and **Practise my weak topics** starts with the weakest |

Also worth a click: **Explain it another way** on a point you missed, **Speak my answer**, and **Read in context** under any quote.

The same five checks run as [one automated test](tests/Feature/JudgeTestsTest.php) on the real sample document, with the AI's answers faked.

## What it does

<img src="docs/images/marked-answer.png" alt="An answer marked point by point, with highlighted quotes from the material" width="480" align="right">

- **Topics** from a PDF or pasted text, each with its pages
- **Four kinds of questions:** why, what would happen if, explain in your own words, spot the mistake
- **Marking point by point**, with a verified quote and page for every point
- **"Your material says something else"** when an answer contradicts the material
- **Explain it another way:** a chain of events, then a comparison with your answer, then short questions and answers
- **Weak topics**, updated after every answer
- **Reviews** after 1, 3 and 7 days, in a "Due today" list
- **Difficulty** that follows your scores
- **Spoken answers**, with a transcript you can correct before it is marked
- **Ask your material**, with sources or an honest "not covered"

<br clear="both">

## How it uses AI

The AI reads, asks and compares. Code checks everything it says and does all the counting.

| Step | Prompt | What code checks before anyone sees it |
|---|---|---|
| Find topics | [`find_topics`](resources/prompts/find_topics.v1.md) | Every topic points to passages that exist |
| Write a question | [`generate_question`](resources/prompts/generate_question.v1.md) | Every key point of a full answer has a real quote behind it |
| Mark an answer | [`mark_answer`](resources/prompts/mark_answer.v1.md) | Every key point is marked once. A claim that you are wrong is dropped unless a real quote proves it. |
| Explain again | [`explain_point`](resources/prompts/explain_point.v1.md) | The explanation comes with a real quote |
| Answer a question | [`ask_material`](resources/prompts/ask_material.v1.md) | At least one real quote, or the answer is not shown |

**How a quote is checked.** [`QuoteValidator`](app/Services/Ai/Validators/QuoteValidator.php) looks for the AI's quote in the stored text. Every letter and digit must match. Only case, spaces and punctuation may differ, because PDFs mangle them. The learner then sees the material's own words, not the AI's copy.

**How "not covered" is decided.** Passages are found by meaning: embeddings, compared with cosine similarity. If nothing is close enough, the app says "not covered" without asking the AI. If something is close, the AI must still prove its answer with a quote, or say it isn't covered.

### When the AI gets it wrong

Invalid output is sent back once with the list of errors. If Gemini fails, Groq takes over. If that fails too:

| Step | What the learner gets |
|---|---|
| Topics | Topics by page. Everything else works the same. |
| Question | "We could not write a good question", with a retry button. An unproven question is never shown. |
| Marking | The key points with their quotes, so learners can mark themselves |
| Explain again | A message. The original line stays on screen. |
| Ask | The closest passages, without an AI answer |
| Embeddings | Keyword search |
| Voice | A message. Typing always works. |

### What the AI never does

- Calculate a score, a weak topic, a difficulty or a review date
- Tell you that you are wrong without a line from your material
- See your name, your email or anyone else's material

### Rules in code

They are in [`app/Services/Rules`](app/Services/Rules), each with tests.

- **Score:** covered points count 1, partly covered 0.5, missing 0. An answer that contradicts the material gets 75 at most.
- **Mastery:** the average of the last three scores, weighted 3, 2, 1 from new to old. Below 60 is weak.
- **Reviews:** below 60 comes back tomorrow. Good answers move on to 3 days, then 7. Answering well before the review is due doesn't skip ahead, because it doesn't show you will remember it later.
- **Difficulty:** 80 or more makes the next question harder, below 50 makes it easier.

## Architecture

```mermaid
flowchart TD
    L["Learner: PDF, text or voice"] --> W["Laravel + Livewire"]

    subgraph read ["Reading the material"]
        W --> X["Extract text, then delete the file"]
        X --> C["Split into passages, never across pages"]
    end

    C --> DB[("PostgreSQL")]
    DB --> P["Versioned prompt + labelled passages"]

    subgraph ai ["AI"]
        P --> G["Gemini"]
        G -. "fails" .-> Q["Groq"]
    end

    G --> V{"Validators: is every quote in the material?"}
    Q --> V
    V -- "no: retry once with the errors" --> P
    V -- "still no" --> F["Fallback without AI"]
    V -- "yes" --> R["Rules in code: score, mastery, reviews, difficulty"]
    R --> S["Learner sees the result with quotes and pages"]
    F --> S
```

| Folder | What is in it |
|---|---|
| [`app/Actions`](app/Actions) | One class per thing the app does, such as `GenerateQuestion` and `MarkAnswer` |
| [`app/Services/Ai`](app/Services/Ai) | The AI client with its fallback and log, the providers and the validators |
| [`app/Services/Rules`](app/Services/Rules) | Every calculation. No AI in here. |
| [`app/Services/Retrieval`](app/Services/Retrieval) | Finding passages by meaning, with keyword search as a fallback |
| [`app/Livewire/Materials`](app/Livewire/Materials) | The screens |
| [`resources/prompts`](resources/prompts) | The prompts, as versioned text files |

## Privacy and security

- The uploaded PDF and the voice recording are deleted as soon as their text has been read.
- Deleting a material also deletes its questions, answers, progress and AI log.
- Guest accounts are deleted after 7 days without a visit.
- A policy protects every material, so nobody can open someone else's. All ids are UUIDs.
- Limits per learner protect the shared free AI quota.
- The text of your material and your answers are sent to Google (Gemini) and Groq. On Gemini's free tier, Google may use them to improve its products, so **please don't upload confidential documents**.

## Run it locally

You need PHP 8.5 with the `intl` and `pdo_sqlite` extensions, Composer and Node 22 or newer. No database server is needed.

```bash
git clone https://github.com/rivenholdco/groundwork.git
cd groundwork
composer setup
php artisan serve
```

Open http://localhost:8000.

For the AI features, add free keys from [Google AI Studio](https://aistudio.google.com/apikey) and [Groq](https://console.groq.com/keys) to `.env` as `GEMINI_API_KEY` and `GROQ_API_KEY`. Without keys, the demo still opens and you mark your own answers.

PHP accepts uploads of 2 MB by default. For larger PDFs, raise `upload_max_filesize` and `post_max_size` in your `php.ini`.

```bash
composer test   # code style, static analysis and all tests
```

The live app runs on [Render](https://render.com) from the [`Dockerfile`](Dockerfile), with PostgreSQL on [Neon](https://neon.com).

## Built with

| Part | Used for | Licence |
|---|---|---|
| [Laravel 13](https://laravel.com) and its [Livewire starter kit](https://github.com/laravel/livewire-starter-kit) | Framework, login and settings pages, page layout | MIT |
| Laravel Fortify, Passkeys, Tinker, Chisel | Login, passkeys, console, starter kit setup | MIT |
| [Livewire 4](https://livewire.laravel.com) with Alpine.js, Blaze | Interactive pages | MIT |
| [Flux UI](https://fluxui.dev) (free version) | Buttons, forms and icons | Flux licence |
| [smalot/pdfparser](https://github.com/smalot/pdfparser) | Reading text from PDFs | LGPL-3.0 |
| [Tailwind CSS 4](https://tailwindcss.com), Vite+, laravel-vite-plugin, concurrently | Styles and build | MIT |
| [Instrument Sans](https://fonts.bunny.net/family/instrument-sans) | Font | OFL-1.1 |
| Pest, Larastan, Pint, Pail, Pao, Sail, Collision, Faker | Development and tests | MIT |
| Mockery | Tests | BSD-3-Clause |
| [serversideup/php](https://serversideup.net/open-source/docker-php) | Docker image | GPL-3.0 |

**AI services, all on free tiers:** Gemini `gemini-3.5-flash-lite` (main model) and `gemini-embedding-2` (search by meaning), and on Groq `openai/gpt-oss-120b` (fallback) and `whisper-large-v3-turbo` (speech to text).

**Sample document:** text from [*This Dynamic Earth: The Story of Plate Tectonics*](https://pubs.usgs.gov/gip/dynamic/dynamic.html) by W. Jacquelyne Kious and Robert I. Tilling, U.S. Geological Survey, 1996. It is in the public domain. I left out the pictures.

## How I used AI coding assistants

I built this with Claude Code (Anthropic) in VS Code. I chose the problem, the product, the rules and the limits. Claude Code wrote most of the code under my direction, along with the tests and this README, and it tried the prompts on real documents.

Everything was written during the hackathon, and the commits show the order. [The log](docs/AI_ASSISTANT_LOG.md) says what the assistant did in each phase, and [the plan](docs/PLAN.md) shows what I set out to build.

## Limits and next steps

- **A real quote can still be a weak proof.** Code proves that a line is in your material, not that it supports the point. That is why every quote opens in context.
- **Scanned PDFs don't work yet.** They contain pictures of text, and the app tells you so. Reading photos of notes is the next step.
- **Free AI quotas are shared.** When many people practise at once, the fallbacks above appear more often.
- **Next:** web pages as material, more languages, and noticing when you repeat the same mistake across topics.
