# How I used AI coding assistants

I built Groundwork solo, with Claude Code (Anthropic) as a coding assistant in VS Code. I made the product decisions and reviewed every change; Claude Code wrote code under my direction, ran the tests and kept this log. Short bullets per phase.

## Before kickoff (planning only, no code)
- Helped me turn my idea into a written plan (scope, data model, AI safety rules, schedule).
- Checked my Gemini and Groq API keys and listed the models available on the free tiers, so the model names in `.env.example` are current.
- At kickoff, compared the four official problem statements with my plan. I chose PS-01; it helped me rewrite the plan around PS-01's must-haves and judge tests.

## Phase 1: setup and first deploy
- Ran `laravel new` with the Livewire starter kit, Pest and PostgreSQL.
- Wrote the multi-stage Dockerfile for Render and the proxy setting for HTTPS.
- Suggested storing embeddings as JSON and computing cosine similarity in PHP (one material is at most ~150 chunks), instead of pgvector, so retrieval works on any database and in tests.
- Diagnosed the first failed deploy: Laravel's logs were invisible under PHP-FPM, then showed a missing `APP_KEY` on Render.

## Phase 2: data model and access
- Wrote the migrations, models, enums and factories from the plan's data model, with UUID keys and cascading deletes.
- Wrote the one-click guest and demo sessions, `MaterialPolicy`, and their tests.
- Removed starter kit features that need a mail server (email verification, password reset).
- Pointed out that the AI log stores quotes from the material, so it now gets deleted together with the material.

## Phase 3: adding material
- Wrote the PDF text extraction (with `smalot/pdfparser`), the text cleaner, the passage splitter (`Chunker`) and their tests.
- Wrote the add, list, view and delete pages for materials.
- Its test for "the uploaded file is deleted" caught that Livewire also leaves the original file name on disk; that is now deleted too.
- Checked extraction against a real 15-page paper.

## Phase 4: AI client and topics
- Timed the free Gemini models on a small request. The newest Flash models took 25–38 seconds or were overloaded, so we use `gemini-3.5-flash-lite` with Groq as the fallback.
- Wrote `AiClient` (provider fallback, one retry with the validator's errors, reuse of valid answers, `ai_runs` log), `PromptLoader`, the `find_topics` prompt, its validator and the page-based fallback, with tests.
- Ran it on a real 15-page paper with both providers. The first prompt version missed the last sections, so we changed it to ask for full coverage.

## Phases 5 and 6: questions, marking and weak topics
- Suggested a stricter quote check than my plan's 85% fuzzy match: the letters and digits must match exactly, and the app shows the material's own text instead of the AI's copy.
- Wrote the question and marking prompts, their validators, the score, mastery and weak-topic rules, the practice screen, the self-marking fallback and their tests.
- Ran real questions and answers on a 15-page paper in English and Indonesian: full, partial, vague and contradicting answers, and one that told the AI to mark everything as covered (scored 0).
- That run showed three problems, now fixed: an unrelated key point added as padding, key point labels returned in the wrong form, and quotes losing a minus or percent sign.
- Walked through the whole flow in headless Chrome, on desktop and phone sizes.
- Known limit it pointed out: code proves that a quote is in the material, not that it supports the key point. Learners can open each quote in context to judge for themselves.

## Phase 7: ask your material and languages
- Measured similarity scores on a real paper before choosing the "not covered" threshold. My plan's 0.55 would have let "What is the capital of France?" through, so it is 0.60 now.
- Found that the free embedding quota counts every passage, and suggested indexing with the first question instead of at upload.
- Wrote the retrieval, the keyword fallback, the `ask_material` prompt, its validator, the ask box and their tests.
- Asked 14 real questions in English and Indonesian, including near misses ("Who founded OpenAI?") and one telling the tutor to ignore the material. All 14 were decided correctly.
- Wrote the language switch and the Indonesian translation, plus a test that fails when a text has no translation.

## Phase 8: sample document, demo, limits and cleanup
- Checked the licence of the planned OpenStax chapter and found a notice against use in generative AI. Suggested a public domain text from the U.S. Geological Survey instead, and typeset the sample PDF from it.
- Suggested a private demo copy per visitor instead of one shared account.
- Generated the demo content with the app itself and the real AI. The student answers in it, right and wrong, were written by Claude Code for the demo.
- Wrote the usage limits, the deletion of inactive guests and their tests.
- Wrote one test that takes a new guest through all five judge tests with the real sample PDF.

## Phase 9: reviews, difficulty and spoken answers
- Pointed out that my review rule let a learner finish the 1, 3 and 7 day schedule in five minutes. Passing early now keeps the review date.
- Wrote `ReviewScheduler`, `DifficultyAdjuster`, the "Due today" list, the recorder, the Whisper client and their tests.
- Tried Whisper on silence: it answered "Thank you." and reported that it was sure. Transcripts under 3 words are therefore treated as "nothing heard".
- Tested speaking an answer in Chrome with a fake microphone and the real Whisper, plus silence and a blocked microphone.

## Polish
- Took screenshots of every page in light and dark, on desktop and phone sizes, and listed what still looked like the starter kit.
- Drew the logo and icons, put a real marked answer from the demo on the landing page, and gave every quote from the material the same highlighter look.
- Wrote the error pages in both languages and removed two unused starter kit layouts.

## Explain it another way
- The idea came from my own study routine, where I often need a second explanation. Claude Code suggested limiting it to the learner's material.
- Wrote the prompt, the validator, the component and the tests.
- Compared real explanations in three rounds. Asked only for "another way", the AI said the same thing again, so code now picks a different approach each time.

## README
- Wrote the README from the code and the plan, and checked its links and licences.
- Followed its setup steps in a fresh clone, with and without AI keys. That showed `.env.example` needed a database server, so it now uses SQLite.

## Slides without spaces
- I tried an Indonesian PDF made from slides and the words were glued together. Claude Code found that the file has no space characters: each word is placed on its own.
- Wrote `PdfWordGaps`, which measures the gaps between the words. It keeps the first reading if a letter changes or the PDF does not list its letter widths.
- Compared both readings on all 57 pages: every letter stayed the same, and the sample PDF reads exactly as before.

## Demo video
- I chose the voice and the opening. Claude Code wrote the script and built the video in code with [Remotion](https://remotion.dev), with motion ideas from video-shotcraft (Apache-2.0).
- The app screens are recordings of the live app, with some waiting time cut out. The voice is an AI voice from ElevenLabs.
