:navigation-title: variable.register.set
.. include:: /Includes.rst.txt

.. _fluidtypo3-vhs-variable-register-set:

==============================================================
variable.register.set ViewHelper `<vhs:variable.register.set>`
==============================================================


Variable\Register: Set
======================

Sets a named value in the current TypoScript register.

Use ``{value -> v:variable.register.set(name: 'myVar')}`` to store ``{value}`` under ``myVar``.
TYPO3 v14 accepts only scalar values in its register.


.. _fluidtypo3-vhs-variable-register-set_arguments:

Arguments
=========


.. _variable.register.set_value:

value
-----

:aspect:`DataType`
   mixed

:aspect:`Required`
   false
:aspect:`Description`
   Value to set

.. _variable.register.set_name:

name
----

:aspect:`DataType`
   string

:aspect:`Required`
   true
:aspect:`Description`
   Name of register
