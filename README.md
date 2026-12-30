# GuestPostManager
**All the guest posts and paid links of your site in one list.** GuestPostManager finds the articles that link to other sites, remembers who ordered each post and until when you agreed to keep it, and tells you when something needs your attention. One zip for Evolution CMS 1.4, 3.1 Community Edition and 3.5 (PHP 7.4+).

## Features
- **Find**: reads all the articles and lists the ones with links to other sites, so the guest posts you forgot to mark come out. Social networks and sources can be ignored.
- **Deadlines**: how long each link must stay, with the usual times proposed and a different one for each post when needed. Expired and expiring posts are in evidence.
- **Missing links**: if the link of a client disappears from the article before time, or the article is unpublished, you know it at once.
- **Home page**: how many days a post was promised on the home page, and whether it is still there.
- **Clients**: posts, deadlines and sites of each client.
- **Export**: Excel, CSV and PDF, with the columns you choose, of the selected posts or of the filtered list. For each client, a file ready to send.
- **Link check**: with a button, asks the sites of the clients whether the linked pages still exist, and tells you about missing pages and changed domains.
- **Link removal**: takes the client's links out of the selected articles and leaves the words, with a preview and an undo.
- **Your TVs**: works with the TVs you already have, and never touches their other values.
- **You decide**: the module never removes links unless you ask, and never removes articles.

Install the zip with **Extras**, then write the names of your TVs in the module configuration: the one that marks the guest posts, the client, the home page positions.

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

   Do the same with DocLister filters that look for `no`. `AND(tv:InHome:is:si)` stays as it is.
2. **Open the TV** (Elements > Template Variables), and note down its type, options and default value, in case you want to go back.
3. **Input type**: Check Box. **Input option values**: `In home==si`. The value saved is the same `si` as before.
4. **Default value**: delete the text, leave the field empty and save.
5. **Check**: the articles on the home page are still ticked, and the home page shows the same ones. Articles that hold an old `no` are simply not ticked: the `no` goes away the next time you save them.

## 0.2.0
- Export to Excel, CSV and PDF, also for a single client
- Check of the clients' links
- Removal of the clients' links, with preview and undo

## 0.1.1
- Configuration: value that means "on the home page"
- README: how to turn a yes/no TV of the home page into a checkbox

## 0.1.0
- First version, for testing. English and Italian
