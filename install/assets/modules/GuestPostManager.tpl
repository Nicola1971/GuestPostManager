/**
 * GuestPostManager
 *
 * Guest posts and paid links of your site: find them, know who ordered them and until when to keep them
 *
 * @category    module
 * @version     0.6.2
 * @author      Nicola Lambathakis
 * @license     http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @icon        fa fa-handshake-o
 * @internal    @shareparams 0
 * @internal    @installset base
 * @internal    @modx_category Content
 * @internal    @properties &guest_tv=TV that marks the guest posts;string;GuestTv &mark_value=Its value for a guest post;string;guestpost &list_value=Its value for an article with paid links (if empty, not used);string;linklist &client_tv=TV with the name of the client (if empty, not used);string;Client &home_tv1=TV that publishes on the home page (if empty, not used);string;PublishInHome1 &home_tv2=Second TV of the home page (if empty, not used);string;PublishInHome2 &home_value=Value of these TVs that means on the home page (if empty, any value except 0 and no);string; &keep_months=Months to keep a guest post, if the agreement does not say otherwise;string;36 &list_months=Months to keep paid links, if the agreement does not say otherwise;string;12 &home_days=Days on the home page, if the agreement does not say otherwise;string;30 &warn_days=Days of notice before a deadline;string;30 &dofollow=Warn if the link of a client is nofollow or sponsored;list;no,yes;no &mail_to=E-mail address for the reminders (if empty, no mail);string; &mail_home=Reminder also when the days on the home page end;list;no,yes;no &currency=Currency of the prices;string;EUR &per_page=Rows per page;string;50
 * @documentation Requirements: Evolution CMS 1.4 or later (3.1 and 3.5 supported), PHP 7.4 or later
 * @reportissues https://github.com/Nicola1971/GuestPostManager/issues
 * @lastupdate  31/12/2026
 */
return require MODX_BASE_PATH . 'assets/modules/guestpostmanager/guestpostmanager.module.php';
