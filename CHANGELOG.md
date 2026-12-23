# User Tags 2.0.1 - 2026-12-23

- Fix fatal error on administration pages of other plugins whose tabs have no id (#3)

# User Tags 2.0.0 - 2026-12-18

- Permissions per minimum status, groups and users, for adding and for deleting tags
- Optional moderation of added and deleted tags, with users who skip it
- Options to show pending added or deleted tags to their author
- "Pending" tab on the Tags page of the administration, to validate or reject changes in bulk

# User Tags 1.1.0 - 2026-03-07

- Fix warnings

# User Tags 1.0.6 - 2026-03-04

- Fix php warning, thanks to PHPStan

# User Tags 1.0.5 - 2025-02-09

- Fix popup help that prevents others plugins to use that popup

# User Tags 1.0.4 - 2024-02-02

- Fix undefined T4U_RELATED_TAGS variable

# User Tags 1.0.3 - 2024-02-01

- page[MESSAGE_TYPE] must be an array

# User Tags 1.0.2 - 2024-02-01

- Fix issue when several messages were added to queue

# User Tags 1.0.1 - 2023-12-30

- Partially revert previous commit to make plugin still compatible with PHP 7.4

# User Tags 1.0.0 - 2023-12-30

- Make plugin compatible with piwigo 14

# User Tags 0.9.5 - 2022-01-13

- Add sl_SI (Slovenian) translation

# User Tags 0.9.4 - 2022-01-12

- Compatibility with Piwigo 12 : link to admin

# User Tags 0.9.3 - 2019-11-17

- Fix use of old method in config class. Thanks to Jens <jens@hetmanek.de>

# User Tags 0.9.2 - 2019-04-20

- Fix deprecated used of \_\_autoload

# User Tags 0.9.1 - 2019-04-14

- Make plugin compatible with piwigo 2.9.\*

# User Tags 0.9.0 - 2014-10-15

- Make plugin compatible with piwigo 2.7.\*

# User Tags 0.8.3 - 2013-11-23

- small issue with paramter called by value

# User Tags 0.8.1 - 2013-04-07

- no change.

# User Tags 0.8.0 - 2013-04-07

- Admin can allow users to add only existing tags.

# User Tags 0.7.5 - 2013-02-23

- Fix issue : search for tags was case sensistive.

# User Tags 0.7.4 - 2013-02-23

- Fix issue with some themes when selection #Tags too small.

# User Tags 0.7.3 - 2013-02-15

- Fix issue that altering picture page content
- Fix possible sql injections issues

# User Tags 0.7.2 - 2013-01-18

- Fix issue with path in help pages

# User Tags 0.7.1 - 2012-09-12

- Fix issue with image without tag

# User Tags 0.7.0 - 2012-09-11

- Fix incompatibility with piwigo 2.4.x
- Fix issue when adding similary tags

# User Tags 0.6.1 - 2011-07-18

- Fix installation issue

# User Tags 0.6.0 - 2011-07-14

- Make plugin works as expected using webservice.

# User Tags 0.5.2 - 2011-05-29

- Improve javascript and fix some issues

# User Tags 0.5.1 - 2011-05-29

- Fix incompatibility with simple theme

# User Tags 0.5.0 - 2011-05-27

- Fix incompatibility with piwigo 2.2
- Change jquery plugin from fcbkcomplete to tokeninput

# User Tags 0.4.2 - 2011-02-19

- add no_NO (Norwegian) thanks to atlew

# User Tags 0.4.1 - 2011-02-01

- Fix javascript issue for Internet Explorer 8.
  That browser takes the word "class" as a javascript reserved word
  and aborts the script. Thanks to cljosse.

# User Tags 0.4.0 - 2011-02-01

- Fix translation issue
- Fix bugs with special configuration params : - $conf['question_mark_in_urls'] = false; - $conf['php_extension_in_urls'] = false;
- Prepare piwigo release 2.2 (func_combine_script instead of func_known_script)

# User Tags 0.3.5 - 2010-09-18

- Add German and Italian translation

# User Tags 0.3.4 - 2010-09-13

- Fix regression (incompatibility with PY GVideo and Charlies')

# User Tags 0.3.3 - 2010-09-05

- Remove plugin configuration file when user removes the plugin.

# User Tags 0.3.2 - 2010-09-04

- Fix problem of permission check

# User Tags 0.3.1 - 2010-08-29

- Fix incompatibility with PY GVideo (and Charlies')
- Fix problem when deleting last related tag

# User Tags 0.3.0 - 2010-08-28

- update tags with ajax request

# User Tags 0.2.1 - 2010-08-28

- small bug : misspelling

# User Tags 0.2.0 - 2010-08-26

- add permissions on add tags widget
- use default theme jquery library
- add help

# User Tags 0.1.0 - 2010-08-24

- first public release
