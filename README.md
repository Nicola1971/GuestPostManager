# GuestPostManager
**All the guest posts and paid links of your site in one list.** GuestPostManager finds the articles that link to other sites, remembers who ordered each post and until when you agreed to keep it, and tells you when something needs your attention. One zip for Evolution CMS 1.4, 3.1 Community Edition and 3.5 (PHP 7.4+).

## Features
- **Find**: reads all the articles and lists the ones with links to other sites, so the guest posts you forgot to mark come out. Social networks and sources can be ignored.
- **Deadlines**: how long each link must stay: 3 years if you do not say otherwise (you choose it in the configuration), or a different time for each post. Expired and expiring posts are in evidence.
- **Missing links**: if the link of a client disappears from the article before time, or the article is unpublished, you know it at once.
- **Home page**: 30 days if you do not say otherwise (you choose it in the configuration). The module tells you if a post is missing from the home page before time, or still there when its days are over. What to do is up to you.
- **Clients**: posts, deadlines and sites of each client.
- **Export**: Excel, CSV and PDF, with the columns you choose, of the selected posts or of the filtered list. For each client, a file ready to send.
- **Link check**: with a button, asks the sites of the clients whether the linked pages still exist, and tells you about missing pages and changed domains.
- **Do-follow check** (optional): if you promise do-follow links, warns when the link of a client is `nofollow` or `sponsored`. It reads the text of the article: what a plugin or the template adds on the page is not seen. Posts whose client accepts it can be left out. Google asks for one of the two on paid links: the choice is yours.
- **Link removal**: takes the client's links out of the selected articles and leaves the words, with a preview and an undo.
- **Brand mentions**: label the posts that name the client without a link, and the missing link is no longer reported.
- **Reminder by e-mail**: a mail to you on the day a post expires. A second option, off by default, also tells you when the days on the home page end. Never to the clients.
- **Your TVs**: works with the TVs you already have, and never touches their other values.
- **You decide**: the module never removes links unless you ask, and never removes articles.

Install the zip with **Extras**, then write the names of your TVs in the module configuration: the one that marks the guest posts, the client, the home page positions.

## Reminder by e-mail
Write your address in the module configuration (**E-mail address for the reminders**), then open the **Help** tab and send a test mail. The mail is sent by the plugin **GuestPostReminder**, installed with the module: it looks once a day, when somebody visits the site or signs in to the manager, so no cron job is needed. Each deadline is told once.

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

## 0.5.1
- A link does not open? Mark it with "check again": it keeps the date, and the filter "To check again" finds it
- "Check the links": redirects such as http to https are now followed (they ended in "check by hand"), one page at a time for each site, sites on the same server are checked too
- A site that is online but refuses automatic checks is a quiet "site online", no longer "check by hand"
- The code of the answer, or of the cURL error, is shown beside what is left to check

## 0.5.0
- Clients: click a client to see its articles, with links, deadlines and home page
- Sites: the button "Articles" also finds the links written with www
- "All" is the first filter; red dot also on "Link or article missing" and "Site not answering"

## 0.4.1
- A red dot on "Expired" and "Home page to fix" when there is something in them

## 0.4.0
- Home page: when the agreed days are over the post is flagged again and goes in "To do", as in 0.3.0. The 30 days still hold by default, and the reminder is still a separate option
- Do-follow check of the clients' links (optional, off by default)

## 0.3.1
- The 30 days on the home page are now a real minimum, like the 3 years of the link, no longer a proposal to confirm. When they are over the post can stay: it is only shown beside the date, not in "To do"
- The reminder about the home page is a separate option, off by default

## 0.3.0
- Reminder by e-mail on the day a post expires (optional)
- The usual time to keep a link is now the real deadline, no longer a proposal to confirm
- German, Spanish, French, Dutch, Russian and Ukrainian
- Label for brand mentions, posts without a link
- "Remove all the filters" shows all the posts

## 0.2.0
- Export to Excel, CSV and PDF, also for a single client
- Check of the clients' links
- Removal of the clients' links, with preview and undo

## 0.1.1
- Configuration: value that means "on the home page"
- README: how to turn a yes/no TV of the home page into a checkbox

## 0.1.0
- First version, for testing. English and Italian
