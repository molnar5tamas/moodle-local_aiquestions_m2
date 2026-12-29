# AI Text to questions generator

This plugin helps teachers create multiple-choice questions from their own course material with AI. The questions are saved to the question bank, where they can be reviewed and edited.

## Features

- Create questions from typed text, an uploaded file (TXT, PDF, DOCX, PPTX) or a PDF from a File or SecurePDF activity in the course.
- Request 1–10 or 15 questions, each with one correct and three wrong answers.
- Choose the question category and add your own prefix to question names. Names are also marked with "AI_".
- Generation runs in the background and shows its progress.
- Preview the created questions or download them in GIFT format.
- Administrators can edit the prompt and set the number of retries.

## Requirements

- Moodle 4.5 LTS or later (designed for 4.5 LTS to 5.3 LTS), with cron running.
- An AI service: either a provider in the Moodle AI subsystem or an Ollama server.
- Permission to add questions in the course.
- Optional: `pdftotext` (poppler-utils) as an alternative PDF text extractor.

## Installation

### From a ZIP file

1. Log in as an administrator and go to *Site administration > Plugins > Install plugins*.
2. Upload the ZIP file. You should only be asked for extra details if the plugin type is not detected automatically.
3. Check the plugin validation report and finish the installation.

### Manually

1. Put the contents of this directory in `{your/moodle/dirroot}/local/aiquestions_m2`.
2. Log in as an administrator and go to *Site administration > Notifications* to complete the installation.

Alternatively, complete the installation from the command line:

```bash
php admin/cli/upgrade.php
```

## Configuration

Open *Site administration > Plugins > Local plugins > AI Text to questions generator*
(`https://yourmoodle/admin/settings.php?section=local_aiquestions_m2_settings`) and choose the AI connection.

### Moodle AI subsystem (default)

1. Go to *Site administration > General > AI > AI providers*.
2. Create or configure a provider (for example OpenAI or Azure AI) with its credentials, such as an API key obtained from that service.
3. Enable the provider and its "Generate text" action.

A paid subscription may be required, depending on the provider.

### Direct connection to an Ollama server

The plugin calls the server's OpenAI-compatible API (`/v1/chat/completions`) itself, bypassing the Moodle AI subsystem. You need your own Ollama server or access to a hosted one.

In the plugin settings, set the provider to Ollama and fill in:

- **API URL**: the base address of the server without `/v1`, for example `http://ollama.example.com:11434`.
- **Model**: the name of a model available on that server (default: `llama3`).
- **API key**: only if your server requires one. It is issued by whoever operates the server.

Moodle's HTTP security settings may block local or private addresses and non-standard ports (Ollama uses port 11434 by default). If so, adjust "cURL blocked hosts list" and "cURL allowed ports list" under *Site administration > General > Security > HTTP security*. Allow only what you need.

### Other settings

- **Number of tries**: how many times generation is attempted before it fails.
- **PDF text extraction**: the bundled parser (default) or `pdftotext`, which needs the full path to the program.
- **Presets**: the prompt parts sent to the AI. Only administrators can edit them.

## Usage

1. In a course, or in the question bank of a course, open **Ai Questions** in the secondary navigation.
2. Select the question category. You can create a custom category in the question bank first.
3. Select the number of questions. You can also set a prefix for the question names.
4. Type the text, upload a file or select a course PDF.
5. Click **Generate Questions**.
6. When generation has finished, preview the questions. They are saved in the selected category.

On Moodle 5.0 and later, questions are saved in a course question bank (`mod_qbank`) or another question bank in the course that you can add questions to.

## Data and privacy

The selected AI service receives the administrator's prompt settings, the number of questions, and the text typed by the teacher or extracted from uploaded files and course PDFs. Do not submit personal or confidential information unless your institution allows it to be sent to that service.

In direct Ollama mode the plugin does not send the user's name or ID, and Moodle AI subsystem rate limits and usage reports do not apply.

The plugin stores generation requests and their results in the Moodle database. These records can be exported and deleted through Moodle's privacy tools.

## Limitations

- Input is limited to 160,000 characters.
- Scanned PDFs without a text layer are not supported.
- AI-generated questions can be wrong. Review them before using them in a quiz.

## Third-party library

The plugin includes [PdfParser](https://github.com/smalot/pdfparser) (LGPL-3.0) for extracting text from PDF files.

## Sharing presets

You can share your presets on the [Moodle Docs page](https://docs.moodle.org/402/en/AI_Text_to_questions_generator).

## License

2023 Ruthy Salomon <ruthy.salomon@gmail.com>, Yedidia Klein <yedidia@openapp.co.il>

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE.  See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program.  If not, see <https://www.gnu.org/licenses/>.
