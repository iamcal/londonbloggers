# London Bloggers

In the summer of 2002, while working in london, I started a directory for London blogs - blogs that
were written by people who lived and worked in Greater London. There were a few hundred at the time 
and we would periodically meet up in London to talk about the web. Since I was moderately obsessed 
with the tube map (and still am, only more so), the directory was based on it, with blogs arranged 
by station. The station, line and connection data is included in the <code>data/</code> dir.

Fast forward more than 8 years and the site is getting pretty old. This is my project to rebuild it
from scratch with a nice slippy map and maintainable code. It's based on
<a href="https://github.com/exflickr/flamework">flamework</a>, an open source PHP un-framework. There's 
no sensible reason to run this code yourself, but it's an example of a small flamework app. The public 
nature also encourages me to make is neat. In theory.

Once it's finished, it'll be live at
<a href="http://londonbloggers.iamcal.com">http://londonbloggers.iamcal.com</a>.


## Installation

    ./install.php https://github.com/iamcal/londonbloggers

You'll also need to put the duo secret into `secrets/duo_secret_key`

For the "I'm not a robot" checkbox on the report form, create a reCAPTCHA v2 checkbox key for the
site's domain at https://www.google.com/recaptcha/admin and put its site key in
`secrets/recaptcha_site_key` and its secret key in `secrets/recaptcha_secret_key`. Without them,
the form asks a sum instead.

Reports from that form are kept in the `tube_weblog_reports` table and reviewed at `/admin/reports.php`.
