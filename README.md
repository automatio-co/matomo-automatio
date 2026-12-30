# AutomatioResearch for Matomo

## Description

Your reports say which page gets visits and which website sends them. This plugin adds a page "Research" where you can ask an AI agent the next question without leaving Matomo.

- **Research a question.** Pick a page or a website from the last seven days, or write your own question. The [Automatio](https://automatio.ai) agent searches the web, opens public pages and answers with the sources.
- **Write a draft.** An article or a new text for a page, in Markdown, to copy.
- **Check a text.** Which statements do public sources confirm or contradict?
- **Read a page.** The text of one public page.

It is for people who look after the content or the marketing of a website. It needs an API key of an Automatio account; each use spends credits of that account. The plugin speaks English and German.

**What is sent where:** only the text you send with the form goes to automatio.ai. The plugin sends no report, no visitor data and no address of your Matomo. Picking a page or a website puts its address into the form, and you see it before you send it. See the [privacy policy](https://automatio.ai/privacy).

## Set up

1. Install the plugin and activate it.
2. Make an API key at [automatio.ai/integrations](https://automatio.ai/integrations?tab=api-keys). Switch on agent runs for it and give it a credit limit. New accounts start with 1,000 free credits, without a card.
3. Add the key under Administration > System > General settings > AutomatioResearch, and choose there who may use the page: super users, everybody with admin access to a website (the default), or everybody with an account.

"Research" is then in the menu at the top.

## Example

Pick `https://shop.example.org/heat-pumps` from the list. The form is filled with:

> Read the page https://shop.example.org/heat-pumps. Which questions of a reader does it answer, which does it leave open, and is anything on it out of date?

Change it or send it as it is. A task takes from ten seconds to several minutes. You can leave the page and come back.

## Good to know

- A person can read only the tasks they started.
- The key is not sent back to the browser. Anonymous visitors never get the page.
- An AI writes the answers. Check the sources before you use them.
- Tested in a browser with Matomo 6.0 on PHP 8.4 and Matomo 5.14 on PHP 8.3.

MIT licence. Questions: support@automatio.ai or the [issues](https://github.com/automatio-co/matomo-automatio/issues) of the repository.
