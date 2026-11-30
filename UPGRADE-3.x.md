UPGRADE 3.x
===========

UPGRADE FROM 3.4 to 3.5
=======================

### Bundle configuration: `filename` and `writers.xml.show_headers`

The `filename` options of the writers (`sonata_exporter.writers.<format>.filename`) are deprecated.
The exporter service streams the export into the HTTP response, which only works with the default
`php://output`. A path to a file breaks the exporter service from the second request on. Remove the
options. To export into a file, create the writer yourself and use `Sonata\Exporter\Handler`.

The option `sonata_exporter.writers.xml.show_headers` is deprecated, it never had an effect. Remove it.
