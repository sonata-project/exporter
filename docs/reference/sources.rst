=======
Sources
=======

You may export data from various sources:

* PHP Array
* CSV
* Doctrine Query (ORM & ODM supported)
* Doctrine DBAL connection with an SQL query
* PDO Statement
* PHP Iterator instance
* PHP Iterator with a callback on current
* XML
* Excel XML
* Sitemap (Takes another iterator)
* Chain (can aggregate data from several different iterators)

You may also create your own. To do so, create a class that implements ``\Iterator``.

The Doctrine ORM and ODM sources clear the entity or document manager regularly (every 100 rows
by default) to free memory. This detaches all managed objects, also the ones of your application,
and discards changes that are not flushed yet. Flush your changes before an export.
