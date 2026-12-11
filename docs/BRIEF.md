# Edvinci AI Hackathon 2026: official brief (copied 11 Dec 2026)

**Chosen: PS-01, "AI for learning" track.** Submit under the "AI for learning" track.

---

## Rules (summary of the official rules page)

**Organiser:** Edvinci Technologies Private Limited ("Edvinci"). Questions: support@edvinci.com (Mon–Sat, 10:00–18:00 IST).

**Dates (WIB):**
| What | When |
|---|---|
| Live kickoff | Fri 11 Dec, 21:30 |
| Hacking starts | **Fri 11 Dec, 22:30** |
| Submission deadline | **Sun 13 Dec, 22:30** (Edvinci's server clock decides) |
| Our own deadline | Sun 13 Dec, 19:00 |
| Results | Sun 20 Dec |

**Entry:**
- Solo only. You can discuss ideas, but the code, design and demo must be your own.
- **Code is written between the start and the deadline, and the commit history should show it.** Planning, sketches and setting up accounts and tools beforehand are allowed.
- Open-source libraries, public APIs, frameworks and starter templates are allowed. **List them in the README.**
- AI coding assistants are allowed. **Say in the README how you used them.**
- **AI must do real work** as a working part of the product.
- Nothing illegal, infringing, harmful, hateful or sexually explicit.

**Submit** (from the Hackathon page, before the deadline, editable until then):
1. A public GitHub repo with a README: what it does, how to run it, how it uses AI
2. A live link anyone can open (Render is listed as OK)
3. A demo video of 3 minutes or less (YouTube, Google Drive or Loom)
4. A short description: the problem, who it's for, how AI helps

**The repo is judged as it was at the deadline.** Later commits are ignored. Keep the repo public and the links working until the results (20 Dec).

**Judging (out of 100):**
| Criterion | Weight | What they look for |
|---|---|---|
| It works | 30% | Live at a public link, the AI feature runs end to end. Judges use it. |
| Use of AI | 25% | Sensible prompts, retrieval or tools, and a plan for when the AI gets it wrong |
| Engineering | 20% | Readable code, a README with setup steps, a commit history that shows how it was built |
| Usefulness | 15% | A real problem for a real user, and a reason to come back |
| Demo | 10% | Video of 3 minutes or less: problem, product, how it works |

- Shortlisted participants may get a **video call to walk through their code**. Know the codebase.
- Tie-break: the higher "It works" score ranks first.

**Disqualified if:** copied without credit, **built before the start**, built by more than one person or through more than one account, breaks the rules or the law, harmful or offensive, or the entrant harasses others.

**Prizes:** Winner Rp 2,000,000 + a Full Stack AI Developer scholarship (Rp 3,200,000) + certificate. 1st and 2nd runner-up: the scholarship + certificate. Everyone with a valid entry gets a participation certificate.

**Rights:** you own your code. Edvinci may view, run and test it for judging, and show winners' projects to announce results.

---

## PS-01 (CHOSEN): Turn any study material into a tutor that checks real understanding

Track: **AI for learning**. Difficulty: Intermediate. Skills: RAG, prompting, evaluation, full-stack.

**Problem:** students re-read and only recognise words. Self-testing works, but writing questions and checking answers is slow. General chatbots answer from the internet, make things up and never check understanding. Teachers can't write personal questions for 40+ students.

**Who:** any student in any country (high school, university, certification). Many study in a language that isn't their first, so **the learner chooses the language of questions and feedback.**

**Build:** a web app where a learner adds their own material (PDF, pasted notes or a web page) and gets a tutor built **only on that material**. It asks questions that test understanding, marks typed answers, explains what was missing **with a reference to the exact part of the material**, and tracks weak topics to come back to them. **The heart is grounding:** every question, answer and piece of feedback comes from the learner's material, not the model's general knowledge.

**Must have (6):**
1. Upload or paste material (**at least PDF and plain text**) and process it into **topics the learner can see**
2. Questions that test understanding, not recall: "why", "what would happen if", "explain in your own words", "spot the mistake"
3. Marking of free-text answers with **a score, what was right, what was missing, and a quote or page reference** from the material
4. A **weak-topics view that updates as the learner answers**, and a **"practise my weak topics"** mode
5. An honest **"this isn't covered in your material"** answer for questions outside it
6. The learner **chooses the language** of questions and feedback (at least two)

**Bonus:**
- Difficulty that adapts to how the learner is doing
- Spoken answers (speech to text)
- Scanned pages or photos of handwritten notes
- Spaced repetition: weak topics return after a day, then three days, then a week

**Guardrails:**
- Never mark an answer wrong using facts that aren't in the material; say what the material says instead
- Show where every answer came from, so the learner can check it
- Don't keep uploaded material longer than the learner wants; **give a way to delete it**

**How judges will test it (on the live app):**
1. Upload the **sample document from the README** and answer five questions, some well and some badly
2. Upload **their own 10–20 page PDF** and check that the questions are about it
3. Ask something **not in the document** and expect the tutor to say so
4. **Switch the language** and check that the questions and feedback follow
5. Answer **two questions on the same topic wrongly** and check that the weak-topics view changes

**Suggested resources:** Gemini API (free, reads PDFs), Groq API, OpenRouter free models, Ollama, Vercel AI SDK, Chroma, OpenStax free textbooks (good for the sample document).

---

## Not chosen (kept for reference)

### PS-02: Turn a pile of receipts into a finished expense report
Track: AI for work. Intermediate. Vision, structured output, tool calling.
- **Must:** batch upload (JPG/PNG/PDF/screenshots); extract merchant, date, total, currency, tax, category as structured data; convert to one currency **using the historical rate for each date from a real API** (not the model); flag duplicates, unreadable receipts, missing fields and line items that don't add up; confidence per field + manual correction; Q&A about spending linked to the receipts; CSV or PDF export.
- **Bonus:** policy checks, email or chat-bot intake, chart by category and week, cost splitting.
- **Guardrails:** never invent a number (leave it empty and flag it); currency maths in code; sample receipts only.
- **Judges:** sample receipts incl. a foreign currency; a blurry receipt gets flagged; a duplicate is detected; a manual fix updates the totals; Q&A traces back to receipts; the downloaded report adds up.

### PS-03: Explain any official document in plain words, in the reader's own language
Track: AI for local communities. Beginner. Long context, prompting, vision, multilingual.
- **Must:** upload a PDF or photo (2+ pages); plain-language summary in a chosen language (2+); key facts (deadlines, amounts, obligations, consequences); a tickable next-steps checklist; Q&A only from the document, quoting the line; warnings on unusual or risky terms with reasons; a "not legal, financial or medical advice" note.
- **Bonus:** read-aloud, add the deadline to a calendar, compare two versions, a very simple mode.
- **Guardrails:** "the document doesn't say" when it doesn't; don't save documents without consent and allow deleting; sample documents only.
- **Judges:** sample document summary in two languages; deadlines and amounts checked; three questions incl. one not answered; a photo of a printed page; the risky-terms warning.

### PS-04: Build an AI agent that finishes a real task for a real person
Track: Open innovation. Advanced. Agents, tool calling, APIs, product thinking.
- **Must:** a plain-language request starts the agent; a visible plan + step-by-step progress (which tool and why); 2+ real tools or APIs; confirmation before send, pay, book, delete or publish; safe failure (retry, ask or stop cleanly); a finished result; README states the user, the task, and the time by hand vs. with the agent.
- **Bonus:** memory between sessions, self-checks its output, multiple languages, a small evaluation (5–10 test tasks).
- **Guardrails:** never irreversible without an explicit yes; API keys stay on the server; test accounts and sample data only.
- **Judges:** the main task end to end; a variation; a forced failure and recovery; confirmation before an irreversible action.
