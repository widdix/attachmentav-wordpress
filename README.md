# attachmentAV - Virus Scan & Malware Protection for form plugins like Contact Form 7, WPForms, Gravity Forms

Virus scan and malware protection for Contact Form 7, WPForms, Gravity Forms, Formidable Forms, Forminator, Iptanus File Upload, and more. Powered by Sophos.

> This plugin requires a subscription and API key: [Get API key](https://attachmentav.com/subscribe/wordpress/)

## Supported Form Plugins

* [Contact Form 7](https://wordpress.org/plugins/contact-form-7/) — virus scan and malware protection for Contact Form 7 file uploads
* [WPForms](https://wordpress.org/plugins/wpforms-lite/) — virus scan and malware protection for WPForms file upload fields
* [Gravity Forms](https://gravity.com) — virus scan and malware protection for Gravity Forms file upload fields
* [Formidable Forms](https://wordpress.org/plugins/formidable/) — virus scan and malware protection for Formidable Forms file uploads
* [Forminator](https://wordpress.org/plugins/forminator/) — virus scan and malware protection for Forminator file upload fields
* [Drag and Drop Multiple File Upload for Contact Form 7](https://wordpress.org/plugins/drag-and-drop-multiple-file-upload-contact-form-7/) — virus scan and malware protection for drag-and-drop file uploads
* [Iptanus File Upload](https://wordpress.org/plugins/wp-file-upload/) — virus scan and malware protection for Iptanus File Upload
* [Media Library](https://wordpress.com/support/media/) — virus scan and malware protection for core WordPress media uploads

## Screenshot

The WordPress plugin scans file uploads via forms for viruses, trojans, and other kinds of malware. Infected files are blocked and an error is shown to the user.

![attachmentAV protects from infected uploads](./plugin/assets/screenshot-1.png)

## Installation

> [Looking for more detailed installation instructions?](https://attachmentav.com/help/setup-guide/wordpress.html)

1. Install attachmentAV either via the WordPress.org plugin repository or by uploading the files to your server. (See instructions on [how to install a WordPress plugin](https://www.wpbeginner.com/beginners-guide/step-by-step-guide-to-install-a-wordpress-plugin-for-beginners/))
1. Activate attachmentAV.
1. Open the attachmentAV plugin settings tab.
1. Create a subscription for the attachmentAV API and enter the API key.

## Help and Feedback

Please contact [hello@attachmentav.com](mailto:hello@attachmentav.com) in case you need help or want to leave feedback. Alternatively, open an issue or send a PR.

## Development

To clear the database, run:

```
docker compose down --volumes
```

Use the following command to spin up a development environment.

```
docker compose up
```

To make email work:

```
docker ps
CONTAINER ID   IMAGE                  COMMAND  
93b4f65875ae   wordpress:latest       "docker-entrypoint.s…"   6 hours ago   Up 6 hours   0.0.0.0:80->80/tcp                  attachmentav-wordpress-wordpress-1

docker exec -it 93b4f65875ae /bin/bash

apt-get update && apt-get install -y sendmail && apt-get clean
/usr/sbin/sendmail -bd
```

Optionally use `ngrok` to get a publicly reachable development domain.

```
ngrok http http://localhost:80
```

> You might need to set the `siteurl` an `home` option in [phpMyAdmin](http://localhost:8081/index.php?route=/sql&pos=0&db=wordpress&table=wp_options) to `http://localhost` or the ngrok URL if this changed since last time.

Inside PHP, use `error_log('log line');` or `error_log(print_r($var, true));` to print debug logs.

### Multisite

A separate compose project spins up a WordPress Multisite Network (subdirectory mode) for testing. It shares port 80 with the single-site environment, so stop one before starting the other.

```
docker compose down                            # stop the single-site environment
docker compose -f compose.multisite.yaml up    # start the multisite environment
```

On first start, the `wpcli` service (see `multisite-setup.sh`) installs the network, writes the multisite `.htaccess` rules, and creates two test subsites. When it finishes, the following URLs are available:

* Network admin: http://localhost/wp-admin/network/ (user: `admin`, password: `admin`)
* Main site: http://localhost/
* Subsites: http://localhost/site1/ and http://localhost/site2/

Activate the plugin either network-wide or per subsite (also possible via the admin UI):

```
docker compose -f compose.multisite.yaml run --rm wpcli wp plugin activate attachmentav --network
docker compose -f compose.multisite.yaml run --rm wpcli wp plugin activate attachmentav --url=http://localhost/site1
```

To reset the multisite database and files:

```
docker compose -f compose.multisite.yaml down --volumes
```

### Acceptance tests

The acceptance tests in `acceptance-test/` upload files with a real browser and scan them with the real attachmentAV API. For the media library and every supported plugin, they check that malware is accepted before attachmentAV is installed and blocked afterwards, including files of exactly 25 MB (25,000,000 bytes) and one byte more. Each target runs in its own WordPress, created with docker compose.

You need Docker, Node.js 22 or later, and an attachmentAV API key.

```
cd acceptance-test
cp .env.example .env          # add the keys, see below
npm ci
npx playwright install chromium
./run.sh contact-form-7       # one target
./run.sh all                  # all targets
KEEP=1 ./run.sh iptanus       # keep WordPress running afterwards
```

The folders in `acceptance-test/targets/` are the available targets. If a test fails, `acceptance-test/test-results/` contains a screenshot, a Playwright trace, and the WordPress log.

GitHub runs the tests for pull requests (except from forks), on `main`, and before each release. It needs:

| Secret or variable | Used for |
|---|---|
| Secret `ACCEPTANCE_TEST_ATTACHMENTAV_API_KEY` | Scanning files, about 50 scans per run of all targets |
| Secret `ACCEPTANCE_TEST_GRAVITYFORMS_LICENSE_KEY` | Downloading Gravity Forms |
| Secret `ACCEPTANCE_TEST_FORMIDABLE_LICENSE_KEY` | Downloading Formidable Forms Pro |
| Secret `ACCEPTANCE_TEST_WPFORMS_LICENSE_KEY` | Licensing WPForms Pro |
| Variable `ACCEPTANCE_TEST_WPFORMS_BUCKET` | S3 bucket that contains `wpforms.zip` |
| Variable `ACCEPTANCE_TEST_AWS_ROLE_ARN` | IAM role that can read this file |

WPForms Pro cannot be downloaded with a license key. Deploy `acceptance-test/aws/wpforms-bucket.yaml` in `eu-west-1`, set the two variables to its outputs, and upload the zip. Repeat the upload to test a newer WPForms version. Locally, set `WPFORMS_ZIP` in `.env` instead.

### Release

* Modify `plugin/README.md`
  * Update `Stable tag`
  * Add an item to `Changelog`
* Modify `plugin/attachmentav.php`
  * Update the `ATTACHMENTAV_VERSION` constant
  * Update `Version` (line 19)
  
* Commit changes.
* Add and push tag:
```
git tag -a v1.0.5 -m "v1.0.5"
git push origin main --tags
```

The workflow `release` will run the acceptance tests first, then synchronize the repository with the WordPress SVN to publish the release.
