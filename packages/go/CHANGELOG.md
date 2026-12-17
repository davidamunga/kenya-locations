# kenya-locations-go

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

- New Go module, `github.com/davidamunga/kenya-locations/packages/go`. It has the same lookups, name
  matching and typo-tolerant search as the other libraries, with no dependencies:
  `kl.GetWardsInConstituency("Westlands")`, `kl.Search("Nairob")`. The data is embedded with
  `go:embed` and parsed on first use, every function is safe for concurrent use, and every value
  returned is a copy.

  Lookups return `nil` when nothing matches or the name is ambiguous. Releases are tagged
  `packages/go/v{version}`. ([#82](https://github.com/DavidAmunga/kenya-locations/pull/82)) by
  [@geoffowuor](https://github.com/geoffowuor)
