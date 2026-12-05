# Piwigo AI
> **Beta** — This plugin is currently in beta. You may encounter bugs or unexpected behavior.

Transform your Piwigo gallery into an AI-powered smart platform!

## Summary
- [Prerequisites](#prerequisites)
- [Installation](#installation)
  - [For Users](#for-users)
  - [For Developers](#for-developers)
- [Features](#features)
- [Advanced settings](#advanced-settings)
- [Dev](#dev)
- [License](#license)

## Prerequisites
- **PHP**: 8.4 minimum
- **Database**: MariaDB 11.8 or newer. The plugin stores vectors and compares them in the database (photo embedding, tags indexation, smart and closed tags modes).
  - On any other database (MySQL, an older MariaDB), the plugin does not install and does not activate, and it says why.
  - A gallery that updates the plugin on such a database sees the same message in the administration. Once the database is updated, deactivate and reactivate the plugin.
- **Public galleries** (the AI server sends results back): PHP `post_max_size` of at least 8 MB, for the batches of tag embeddings. Below, they come by polling, more slowly.

## Installation
### For Users 
Coming..

### For Developers
1. **Clone the Repository**:
   - Clone the Piwigo AI repository to your local machine using:
     ```git clone https://github.com/Piwigo/piwigo-ai.git```
2. **Development and Contributions**:
   - Make your changes or improvements to the code.
   - See the [Dev](#dev) section for building CSS.
   - Test your changes thoroughly.
   - Feel free to submit a pull request if you wish to contribute your changes back to the project.

## Features
- **Descriptions**: a description of each photo, shown after the regular one if enabled (with an optional prefix).
- **Tags**, in one of three modes (Configuration > Tags):
  - **Open**: the AI creates its own tags.
  - **Smart**: the AI prefers the indexed tags of the gallery, and creates a tag only when it fits the photo better.
  - **Closed**: the AI only uses the indexed tags of the gallery, it never creates one.
- **OCR**: the text found in each photo.
- **Embedding**: a vector of each photo and of its tags, used to choose the tags, and later for similar photos and natural-language search.
- **Tags indexation**: from the overview or from the tags page ("Index N tags"), the tags without vector are sent to the AI server in one go, and the progress is followed live. A renamed tag loses its vector until the next indexation.
- **Where to analyze**: in the uploader (per upload options), in the batch manager (Piwigo AI action) and on the edit page of a photo.
- **Private or public gallery**: a private gallery uploads its photos and polls the results; a public one lets the AI server fetch the photos and send the results back, with polling as a fallback.

### On the edit page of a photo
- A robot in the title tells the state of the photo, by its colour and its tooltip: analyzed (with the date of the last analysis), analysis pending, or never analyzed.
- A robot among the actions of the preview asks for an analysis, with the same options as the batch manager and a reminder of the cost.
- One analysis at a time per photo: a new one is refused while another is waiting.
- The page follows the analysis. When it is finished, it offers to refresh, or to refresh and keep the changes not saved yet: the AI description, the text found and the new tags are then added to the form in place.

### On the tags page
- A robot marks the tags created by the AI.
- **Index N tags**: indexes the tags without vector, next to "Add a tag".
- **Similar tags**, in the menu of a tag: the 10 indexed tags closest to it, at 85% of similarity or more, with their number of photos. In selection mode, the selected tags are merged into the tag.
- **Duplicate tags**: the pairs of indexed tags at 95% of similarity or more, the 50 closest first. Each pair goes from the tag to remove to the tag to keep: the one with the most photos, then the one not created by the AI, then the oldest. For each pair:
  - swap the two tags;
  - merge, with the merge of Piwigo: the photos of the first tag get the second one, then the first tag is deleted;
  - dismiss, when the two tags are not duplicates. The pair is not listed again, until one of its tags is deleted, merged or renamed.

### In the plugin pages
- **Overview**: the credits, the usage, the part of the gallery covered, the analyzed photos and the indexed tags, and the last analyses.
- **Configuration**: the general settings, the tags mode, and the state of the AI server (online or not, analysis available or not, public or private mode).
- **Tickets**: every request sent to the AI server, with its state.
- **Credits**: the credits left. During the open beta, every account is brought back to 1000 credits every day, and a button leads to the form below to ask for more.
- **Bug and feedback**: a form to report a bug, give a feedback or ask for credits. Once a message is sent, the page says so instead of the form for 15 minutes.

### Live updates
The pages follow what changes on the server by polling: every 5 seconds while something is awaited, every 30 seconds otherwise, never while the tab is hidden, and not after 5 minutes without mouse or keyboard. No WebSocket and no process to run: it works on shared hosting.

## Advanced settings
The similarities used by the plugin can be changed in `local/config/config.inc.php`. A value that is not a number between 0 and 1 is ignored, and the default is used.

| Setting | Default | What it does |
|---|---|---|
| `$conf['piwigo_ai_tags_duplicate_score']` | 0.95 | Two tags at least this close are listed as duplicates. |
| `$conf['piwigo_ai_tags_similar_score']` | 0.85 | A tag less close than this is not listed among the similar tags. |
| `$conf['piwigo_ai_tags_min_score']` | 0.08 | Smart and closed modes: a tag less close to the photo than this is not associated. |
| `$conf['piwigo_ai_tags_same_score']` | 0.95 | Smart and closed modes: a tag proposed by the AI at least this close to an indexed tag becomes that tag. |
| `$conf['piwigo_ai_search_min_score']` | 0.05 | Search by description: a photo less close to the sentence than this is not returned. |
| `$conf['piwigo_ai_tags_redundant_score']` | 0.88 | Smart mode: a new tag at least this close to a tag already kept for the photo is not created. |

Example:
```php
$conf['piwigo_ai_tags_duplicate_score'] = 0.9;
```

## Dev
From the plugin directory (`plugins/piwigo_ai`):

> We are experimenting with Tailwind CSS in this plugin as part of an effort to make Piwigo plugin development a more enjoyable experience for developers.

Build the Tailwind CSS for production (commit `css/output.css` with the templates that need it):
```
npm run css:build
or
npx @tailwindcss/cli -i css/input.css -o css/output.css --minify
```

Watch for CSS changes during development:
```
npm run css:watch
or
npx @tailwindcss/cli -i css/input.css -o css/output.css --minify --watch
```

Database changes go in numbered migrations (`migrations/N-database.php`), applied once each when the plugin is installed, activated or updated. Each one checks the schema before changing it, so it can run again after a partial failure.

### Pages of the core the plugin decorates
The edit page of a photo and the tags page each have a template (`admin/template/picture_modify.tpl`, `admin/template/tags.tpl`) and a script (`admin/js/`):
- PHP only sends data, as a JS constant (`p_ai_display_photo()`, `p_ai_display_tags()` in `include/events_admin.inc.php`);
- the template holds the translated strings, the script tags and the static markup (modals, buttons, row templates);
- the script builds and updates what changes.

### Following a change of the server
A page subscribes to a read method of the web API and is told when its answer changes (`admin/js/realtime.js`, included with `{include file=$P_AI_REALTIME_TPL}`):
```js
p_ai_realtime.subscribe({
  method: 'pwg.ai.analysis_state',
  params: { image_id: 145 },
  change: function(result) {},
  active: function(result) { return result.state === 'pending'; },
});
p_ai_realtime.refresh();
```
All the subscriptions of a page go in one request (`pwg.ai.status`), which calls each method with the rights of the user and answers in the same order. It only accepts GET requests, so read methods.

### Icons
The icons of the plugin (`icon-ai-*`) are a Fontello font in `vendor/fontello`: `config.json` is the file to import on fontello.com to add one.

