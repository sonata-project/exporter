=======
Outputs
=======

Several output formatters are supported:

* CSV
* GSA Feed (Google Search Appliance)
* In Memory (for test purposes mostly)
* JSON
* Sitemap
* XML
* Excel XML
* XLS (an HTML table that Microsoft Excel opens as a spreadsheet)
* XLSX (SpreadsheetML format for Microsoft Excel)

The XLSX writer uses ``phpoffice/phpspreadsheet``, which keeps the whole spreadsheet in memory
until the export is finished. For large exports, prefer CSV.

The sitemap writer expects rows with a ``url`` key and optionally ``lastmod``, ``changefreq``,
``priority`` and ``type`` (``image`` together with a list of ``images``, or ``video`` together
with a ``video`` array). The GSA feed writer expects rows with the keys ``url``, ``mime_type``
and ``action``.

You may also create your own. To do so, simply create a class that implements the ``Sonata\Exporter\Writer\WriterInterface``,
or better, if you know what ``Content-Type`` header should be used along with
your output and what format it produces, ``Sonata\Exporter\Writer\TypedWriterInterface``.
