# GuestPostManager
**All the guest posts and paid links of your site in one list.** GuestPostManager finds the articles that link to other sites, remembers who ordered each post and until when you agreed to keep it, and tells you when something needs your attention. One zip for Evolution CMS 1.4, 3.1 Community Edition and 3.5 (PHP 7.4+).

**more info and instructions:** https://www.tattoocms.it/extras/modules/guestpostmanager.html

## Features
- **Find**: reads all the articles and lists the ones with links to other sites, so the guest posts you forgot to mark come out. Social networks and sources can be ignored.
- **Deadlines**: how long each link must stay: 3 years if you do not say otherwise (you choose it in the configuration), or a different time for each post. Expired and expiring posts are in evidence.
- **Missing links**: if the link of a client disappears from the article before time, or the article is unpublished, you know it at once.
- **Home page**: 30 days if you do not say otherwise (you choose it in the configuration). The module tells you if a post is missing from the home page before time, or still there when its days are over. What to do is up to you.
- **Links worth selling**: the articles you set aside stay in a list of their own, with their links. Go through them for your SEO checks, or offer the site to buy the link.
- **Clients**: posts, invoices, prices and deadlines of each client, with all its articles one click away. Search an invoice number to find its post, or choose a year or a period.
- **Export**: Excel, CSV and PDF, with the columns you choose, of the selected posts or of the filtered list, and of the links found in the site. For each client, a file ready to send.
- **Link check**: with a button, asks the sites of the clients whether the linked pages still exist, and tells you about missing pages and changed domains. What is left in doubt waits in its own filter, with an orange dot. Select the articles to check only their links, to say that a link is fine when it opens for you, or to mark it and check it again later.
- **Do-follow check** (optional): if you promise do-follow links, warns when the link of a client is `nofollow` or `sponsored`. It reads the text of the article: what a plugin or the template adds on the page is not seen. Posts whose client accepts it can be left out. Google asks for one of the two on paid links: the choice is yours.
- **Link removal**: takes the client's links out of the selected articles and leaves the words, with a preview and an undo. In **Find** it also works on any other article, for one link or for the ones you tick.
- **Brand mentions**: label the posts that name the client without a link, and the missing link is no longer reported.
- **Reminder by e-mail**: a mail to you on the day a post expires. A second option, off by default, also tells you when the days on the home page end. Never to the clients.
- **Your TVs**: works with the TVs you already have, and never touches their other values.
- **You decide**: the module never removes links unless you ask, and never removes articles.
- **Speaks 8 languages**: English, Italian, German, Spanish, French, Dutch, Russian and Ukrainian.

## How to start
1. Install the zip with **Extras**.
2. Create the TVs, if you do not have them already, and assign them to the templates of your articles. The names are up to you: these are the ones the module looks for until you change them in its configuration.

   | TV | Type | What it is for |
   |---|---|---|
   | `GuestTv` | Check Box, options `Guest post==guestpost\|\|Paid links==linklist` | Marks the guest posts. The only one you need |
   | `Client` | Text | Who ordered the post |
   | `PublishInHome1`, `PublishInHome2` | Check Box, option `On the home page==1` | Post on the home page, in one or two positions |

3. Open the module, tab **Find**, and search the site. Ignore the sites that are never a client, mark the guest posts, then write client and dates in the agreement of each post.

## Reminder by e-mail
Write your address in the module configuration (**E-mail address for the reminders**), then open the **Help** tab and send a test mail. The mail is sent by the plugin **GuestPostReminder**, installed with the module: it looks once a day, when somebody visits the site (on 1.4 and 3.5 also when somebody signs in to the manager), so no cron job is needed. Each deadline is told once.

## TVs of the home page
New site: the simplest TV is a **checkbox** with the option `On the home page==1` and no default value. In the module configuration, write `1` as the value that means "on the home page".

### From a yes/no TV to a checkbox
You already have a TV with the options `no||si`? It works as it is: write `si` as the value in the module configuration. To turn it into a checkbox without losing the posts already on the home page:

1. **Look for conditions on "no"** in templates, chunks and snippet calls, and turn them around so that they ask for `si`. Without a default value the TV of most articles is empty, and an empty TV is not "no":

   | Condition of the `if` snippet | TV empty | TV `no` | TV `si` |
   |---|---|---|---|
   | `[*InHome*]:is:si` (use this one) | else | else | then |
   | `[*InHome*]:is:no` | **else, like `si`** | then | else |
   | `[*InHome*]:not:no` | **then, like `si`** | else | then |

   DocLister, the list of the articles on the home page: this filter stays as it is, before and after.

   ```
   [[DocLister? &parents=`0` &depth=`5` &filters=`AND(tv:InHome:is:si)`]]
   ```

   If you have filters that look for `no`, turn them around too.
2. **Open the TV** (Elements > Template Variables), and note down its type, options and default value, in case you want to go back.
3. **Input type**: Check Box. **Input option values**: `In home==si`. The value saved is the same `si` as before.
4. **Default value**: delete the text, leave the field empty and save.
5. **Check**: the articles on the home page are still ticked, and the home page shows the same ones. Articles that hold an old `no` are simply not ticked: the `no` goes away the next time you save them.

## 0.6.2
- Clients: filter by year or by dates
- Clients: the invoice numbers are only next to each article, no longer in the row of the client

## 0.6.1
- Links of the selected articles: new buttons "Check now", "It is fine" and "Mark to check again"
- "It is fine" also for the pages that did not answer

## 0.6.0
- First public version
