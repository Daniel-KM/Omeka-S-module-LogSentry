Log Sentry (module for Omeka S)
===============================

> __New versions of this module and support for Omeka S version 3.0 and above
> are available on [GitLab], which seems to respect users and privacy better
> than the previous repository.__

[Log Sentry] is a module for [Omeka S] that allows to log errors and exceptions
via the third party monitoring service [Sentry], that is an open source project.
It allows to log end user errors and to profile and to trace exceptions,
allowing to find issues hard to reproduce quicker.

It can be used with or without module [Log].

**Warning**: the free Sentry subscription plan is limited to 5000 errors or
exceptions by month. There is no limit when Sentry is installed on your own
server (see [Sentry server and license](#sentry-server-and-license)).


Installation
------------

The server should run php 8.0 or later. Php 7.4, the minimum version of Omeka S
v4, is not supported. Note that it can break some modules that require php 7.4.

This module requires the module [Common], that should be installed first.

See general end user documentation for [installing a module].

* From the zip

Download the last release [LogSentry.zip] from the list of releases (the master
does not contain the dependency), and uncompress it in the `modules` directory.

* From the source and for development

If the module was installed from the source, rename the name of the folder of
the module to `LogSentry`, go to the root module, and run:

```sh
composer install --no-dev
```

If an issue appears after upgrade of Omeka, don’t forget to update the packages
of Omeka: `rm -rf vendor && composer install --no-dev`.


Config
------

The configuration is done in the config page of the module in the admin board
(Modules > Log Sentry > Configure). Only the dsn is required:

- Sentry dsn: the url provided by Sentry in your account, used to authenticate
  and log. It is stored encrypted.
- Environment: leave empty to detect it automatically from the Omeka environment
  (development or production).
- Disable Sentry logging: keep the module installed but send nothing.
- Attach the error handler listener: catch more errors during bootstrap.
- Monitor the front-end with javascript and Sentry dsn for javascript: to
  monitor the browser side.

By default, only uncaught exceptions and errors are logged.

Note that it is useless to monitor events that are not at least error or
eventually warning. The aim of Sentry is to deploy it to monitor end users
errors. For development, use other loggers.

Advanced Sentry options (proxy, error rate, hooks, tracing, version, filters,
etc.) are still read from the file `config/local.config.php` at the root of
Omeka, under the keys `['sentry']['options']` and
`['sentry']['javascript']['options']`. The dsn set there is ignored: the one of
the config page is used. See the [documentation about the configuration]. The
browser Sentry sdk must be loaded aside via the key
`['sentry']['javascript']['script']['src']`.

You may also disable the standard error logging: set the option
`['logger']['writers']['sentry']` as `false` in `config/local.config.php`. If it
is `true` (default), the priority can be updated (default
`\Laminas\Log\Logger::ERR`, fine in most cases).


Sentry server and license
-------------------------

The php and javascript sdks used by the module ([sentry/sentry], [facile-it/sentry-module],
browser sdk) are published under the license [MIT].

The Sentry server itself is not open source at release time: it is published
under the [Functional Source License] (FSL-1.1-Apache-2.0, previously the
Business Source License). Each version becomes open source under the license
[Apache 2.0] two years after its publication. Meanwhile, the source code is
public and the license allows any use, including internal and commercial ones,
except to provide a service competing with Sentry. So installing Sentry on your
own server to monitor your own sites is allowed and free.

To install it, use the official [Sentry self-hosted] repository, based on Docker
Compose. It requires a dedicated server with at least 4 cpu cores, 16 GB of
memory, 16 GB of swap, and 20 GB of disk. Then create a project in it and copy
its dsn in the config page of the module.

For a small installation, the lighter [GlitchTip], published under the license
MIT, is compatible with the Sentry sdks, so it can be used with this module too.


TODO
----

- [ ] Add a release number that will include all modules versions or commits (or a hash?).


Warning
-------

Use it at your own risk.

It’s always recommended to backup your files and your databases and to check
your archives regularly so you can roll back if needed.


Troubleshooting
---------------

See online issues on the [module issues] page on GitLab.


License
-------

This module is published under the [CeCILL v2.1] license, compatible with
[GNU/GPL] and approved by [FSF] and [OSI].

This software is governed by the CeCILL license under French law and abiding by
the rules of distribution of free software. You can use, modify and/ or
redistribute the software under the terms of the CeCILL license as circulated by
CEA, CNRS and INRIA at the following URL "http://www.cecill.info".

As a counterpart to the access to the source code and rights to copy, modify and
redistribute granted by the license, users are provided only with a limited
warranty and the software’s author, the holder of the economic rights, and the
successive licensors have only limited liability.

In this respect, the user’s attention is drawn to the risks associated with
loading, using, modifying and/or developing or reproducing the software by the
user in light of its specific status of free software, that may mean that it is
complicated to manipulate, and that also therefore means that it is reserved for
developers and experienced professionals having in-depth computer knowledge.
Users are therefore encouraged to load and test the software’s suitability as
regards their requirements in conditions enabling the security of their systems
and/or data to be ensured and, more generally, to use and operate it in the same
conditions as regards security.

The fact that you are presently reading this means that you have had knowledge
of the CeCILL license and that you accept its terms.

* The libraries [sentry/sentry] and [facile-it/sentry-module] are published
  under the license [MIT].


Copyright
---------

* Copyright Daniel Berthereau, 2017-2026 [Daniel-KM] on GitLab)

* Library [facile-it/sentry-module]: Copyright 2016 Thomas Mauro Vargiu


[Log Sentry]: https://gitlab.com/Daniel-KM/Omeka-S-module-LogSentry
[Omeka S]: https://omeka.org/s
[Log]: https://gitlab.com/Daniel-KM/Omeka-S-module-Log
[Common]: https://gitlab.com/Daniel-KM/Omeka-S-module-Common
[installing a module]: https://omeka.org/s/docs/user-manual/modules/#installing-modules
[LogSentry.zip]: https://gitlab.com/Daniel-KM/Omeka-S-module-LogSentry/-/releases
[documentation about the configuration]: https://docs.sentry.io/platforms/php/configuration/
[Sentry]: https://sentry.io
[sentry/sentry]: https://github.com/getsentry/sentry-php
[facile-it/sentry-module]: https://github.com/facile-it/sentry-module
[module issues]: https://gitlab.com/Daniel-KM/Omeka-S-module-LogSentry/-/work_items
[CeCILL v2.1]: https://www.cecill.info/licences/Licence_CeCILL_V2.1-en.html
[GNU/GPL]: https://www.gnu.org/licenses/gpl-3.0.html
[FSF]: https://www.fsf.org
[OSI]: http://opensource.org
[MIT]: https://opensource.org/licenses/MIT
[Functional Source License]: https://fsl.software
[Apache 2.0]: https://www.apache.org/licenses/LICENSE-2.0
[Sentry self-hosted]: https://develop.sentry.dev/self-hosted/
[GlitchTip]: https://glitchtip.com
[GitLab]: https://gitlab.com/Daniel-KM
[Daniel-KM]: https://gitlab.com/Daniel-KM "Daniel Berthereau"
