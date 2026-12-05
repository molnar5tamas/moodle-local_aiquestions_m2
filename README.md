# AI Text to questions generator

This plugin allows you to automatically create questions on a given text using AI providers through Moodle's built-in AI subsystem. The text may be something the teacher types, a document selected from a course, or a document dragged and dropped into the document field. It supports various AI providers including OpenAI, Azure AI, and others configured through Moodle's AI management interface.

## Requirements

* Moodle 4.5 or higher (required for AI subsystem support). Tested design: Moodle 4.5 LTS up to Moodle 5.3 LTS.
On Moodle 5.0+ the generated questions are saved in a course question bank (mod\_qbank).
* At least one AI provider configured in Moodle's AI subsystem

## Installing via uploaded ZIP file

1. Log in to your Moodle site as an admin and go to *Site administration >
Plugins > Install plugins*.
2. Upload the ZIP file with the plugin code. You should only be prompted to add
extra details if your plugin type is not automatically detected.
3. Check the plugin validation report and finish the installation.

## Installing manually

The plugin can be also installed by putting the contents of this directory to

&#x20;   {your/moodle/dirroot}/local/aiquestions\_m2


Afterwards, log in to your Moodle site as an admin and go to *Site administration >
Notifications* to complete the installation.

Alternatively, you can run

&#x20;   $ php admin/cli/upgrade.php


to complete the installation from the command line.

## Configuration

### AI Provider Setup

1. Go to *Site administration > Plugins > AI > AI subsystem management*
2. Configure your preferred AI provider (OpenAI, Azure AI, etc.)
3. Ensure the AI provider is enabled and properly configured with API keys

### Plugin Settings

1. Go to *Site administration > Plugins > Local plugins > AI text to questions generator*
https://yourmoodle/admin/settings.php?section=local_aiquestions_m2_settings
2. Configure the number of tries and presets as needed
3. The AI provider configuration is handled centrally through Moodle's AI subsystem

## Usage

* In the course's question bank, you can create a custom question category.
* In a course, or in the question bank of a course, you can find the new menu point **Ai Questions** in the secondary navigation.
* Select the question category.
* Select the number of questions. You can set a custom prefix for each question title. 
* Provide the text. The text may be something the teacher types, a document selected from a course, or a document dragged and dropped into the document field.
* Click the "Generate Questions" button.
* The questions will be from the selected question category.

## Presets

* Presets can be edited by the administrator in the module's settings.
* Users can modify presets before creating questions.
* Share your presets at the Moodle Docs page for this plugin: https://docs.moodle.org/402/en/AI\_Text\_to\_questions\_generator.



## License

2023 Ruthy Salomon [ruthy.salomon@gmail.com](mailto:ruthy.salomon@gmail.com) , Yedidia Klein [yedidia@openapp.co.il](mailto:yedidia@openapp.co.il)

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE.  See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program.  If not, see [https://www.gnu.org/licenses/](https://www.gnu.org/licenses/).

