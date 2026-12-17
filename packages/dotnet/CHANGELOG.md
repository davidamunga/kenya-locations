# kenya-locations-dotnet

## 0.2.1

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

## 0.2.0

### Minor Changes

- Rebuild the sub-counties from the Humanitarian Data Exchange and link every ward to one.

  - **Data:** `sub-counties.json` is now the 302 DHIS2 sub-counties from the HDX "Kenya Sub
    Counties" layer (American Red Cross, CC BY, 2019 to 2020), replacing 307 records that were
    mostly constituency names. Two layer entries with no wards (Tiaty, Kalama) are left out. They
    are third-party, not an official KNBS or IEBC list, and are close to constituencies.
  - **Ward link:** every ward in `wards.json` now has a `sub_county_code`, from the HDX
    "Administrative Wards in Kenya 1450" layer. 1,346 wards match by exact name; 104 are matched by
    similar name or inferred from their constituency, and are listed in
    `sources/hdx-kenya-wards/matches.json`.
  - **Codes changed:** sub-county codes are now five digits, the county code plus two digits
    (`04701`), assigned by this project. `data/history.json` maps each old code to its replacement
    (240) or marks it removed (67).
  - **JS and PHP:** `getWardsInSubCounty` and `getSubCountyOfWard` now use the real link instead of
    matching sub-county and constituency names. `Ward` gains `sub_county_code` (JS) and
    `subCountyCode` (PHP). `getSubCountyByCode` zero-pads to five digits.
    ([#76](https://github.com/DavidAmunga/kenya-locations/pull/76))

## 0.1.1

### Patch Changes

- Fix `searchByType` in Kotlin, Swift and .NET returning fewer results than asked for, or none. It
  searched every type, kept the top `limit × 6` and then filtered by type, so for a common word like
  "West" other types filled the slots and no wards survived. The type is now applied before the
  limit, as in JS, PHP and Dart. ([#74](https://github.com/DavidAmunga/kenya-locations/pull/74))

## 0.1.0

### Minor Changes

- Add the `KenyaLocations` .NET package for NuGet: counties, sub-counties, constituencies, wards,
  localities and areas with fast lookups and fuzzy search. Targets `net8.0` and `netstandard2.0`,
  with the data embedded. ([#72](https://github.com/DavidAmunga/kenya-locations/pull/72))
