UPGRADE 3.x
===========

UPGRADE FROM 3.4 to 3.5
=======================

### `CsvWriterTerminate`

`Sonata\Exporter\Writer\CsvWriterTerminate` is deprecated. `CsvWriter` no longer uses it, it passes
the line ending to `fputcsv()` directly. If you use the stream filter yourself, pass the line ending
as `$eol` argument of `fputcsv()` instead.
