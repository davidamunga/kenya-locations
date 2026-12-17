# kenya-locations-python

## 0.1.1

### Patch Changes

- Data update:

  - **Localities** (917 → 938)
    - Added locality Mandera Town (Mandera)
    - Added locality Elwak (Mandera)
    - Added locality Rhamu (Mandera)
    - Added locality Takaba (Mandera)
    - Added locality Lafey (Mandera)
    - Added locality Banissa (Mandera)
    - Added locality Kutulo (Mandera)
    - Added locality Kitale (Trans Nzoia)
    - Added locality Kiminini (Trans Nzoia)
    - Added locality Endebess (Trans Nzoia)
    - Added locality Cherangany (Trans Nzoia)
    - Added locality Saboti (Trans Nzoia)
    - Added locality Kwanza (Trans Nzoia)
    - Added locality Wajir Town (Wajir)
    - Added locality Habaswein (Wajir)
    - Added locality Griftu (Wajir)
    - Added locality Eldas (Wajir)
    - Added locality Tarbaj (Wajir)
    - Added locality Buna (Wajir)
    - Added locality Bute (Wajir)
    - Added locality Diff (Wajir)
  - **Areas** (1,829 → 2,000)
    - Added area Kabarnet Town (Kabarnet, Baringo)
    - Added area Kibingor (Kabarnet, Baringo)
    - Added area Kapkoris (Kabarnet, Baringo)
    - Added area Kaptimbor (Kabarnet, Baringo)
    - Added area Sacho Market (Sacho, Baringo)
    - Added area Kabasis (Sacho, Baringo)
    - Added area Kaptere (Sacho, Baringo)
    - Added area Tenges Market (Tenges, Baringo)
    - Added area Kimalel (Tenges, Baringo)
    - Added area Ewalel (Ewalel Chapchap, Baringo)
    - Added area Chapchap (Ewalel Chapchap, Baringo)
    - Added area Kapropita Market (Kapropita, Baringo)
    - Added area Kaptich (Kapropita, Baringo)
    - Added area Bartabwa Centre (Bartabwa, Baringo)
    - Added area Kapturo (Bartabwa, Baringo)
    - Added area Kabartonjo (Barwessa, Baringo)
    - Added area Barwessa Market (Barwessa, Baringo)
    - Added area Kipsaraman (Barwessa, Baringo)
    - Added area Marigat Town (Marigat, Baringo)
    - Added area Kampi ya Samaki (Marigat, Baringo)
    - Added area Salabani (Marigat, Baringo)
    - Added area Loruk (Marigat, Baringo)
    - Added area Sintaan (Marigat, Baringo)
    - Added area Mukutani Market (Mukutani, Baringo)
    - Added area Mochongoi (Mukutani, Baringo)
    - …and 146 more ([#90](https://github.com/DavidAmunga/kenya-locations/pull/90)) by
      [@davidamunga](https://github.com/davidamunga)

## 0.1.0

### Minor Changes

- New Python package, published on PyPI as `kenya-locations`. It has the same lookups, name matching
  and typo-tolerant search as the other libraries, with no dependencies:
  `kl.get_wards_in_constituency("Westlands")`, `kl.search("Nairob")`.

  Optional extras add framework support. `pip install "kenya-locations[django]"` adds model fields
  that store codes, chained county, constituency and ward selects for forms and the admin, hierarchy
  validation, and JSON drill-down views. `pip install "kenya-locations[fastapi]"` adds a ready-made
  read-only router, path dependencies and Pydantic code types.

  Lookups return `None` when nothing matches, and the `require_*` functions raise
  `LocationNotFoundError` or `AmbiguousLocationError` with a message that lists the candidates.
  Arguments of the wrong type raise `TypeError`.
  ([#79](https://github.com/DavidAmunga/kenya-locations/pull/79)) by
  [@achingachris](https://github.com/achingachris)
