# Store-Delivery Evidence – Filzmann Kalender (CAL-STORE-08)

## 1. Zertifikat
- Zertifikats-PR nextcloud/app-certificate-requests #1510 MERGED am 2026-11-30, Checks grün (validate-csr-cn, validate-folders, DCO).
- Zertifikat ~/.nextcloud/certificates/flzcalendar.crt, CN=flzcalendar, gültig bis 2037-03-07, chmod 600. Signing-Key: ~/.nextcloud/certificates/flzcalendar.key. Niemals Keys in Repo/Doku.

## 2. Signiertes Store-Paket
- Paket: /tmp/storesign-flzcalendar/dist/flzcalendar-store-flzcalendar-store-1-signed.tar.gz (Repo-Stand Commit 099a563, Version 0.15.0-rc.2 aus appinfo/info.xml)
- SHA-256: d83b506b695d3a40cc5af5e697eb3f15287c065043cfa95e93a0adeda44de544
- Signierung: reproduzierbarer Build (scripts/build-app-store-candidate.sh + create-reproducible-tar-gz.sh, SOURCE_DATE_EPOCH=Commit-Zeit), dann in DDEV (nextcloud-dev) `ddev exec -d /var/www/html/html php occ integrity:sign-app --path=... --privateKey=... --certificate=...` (NC 35 hat kein appstore:sign), signature.json zurück ins Paket, repack. Keine Schlüssel im Repo/Workflow.

## 3. GitHub-Release (Download-Quelle für den Store)
- Release-Tag store-1 in Filzmann/nextcloud-flzcalendar: https://github.com/Filzmann/nextcloud-flzcalendar/releases/download/store-1/flzcalendar-store-flzcalendar-store-1-signed.tar.gz
- Download-URL per curl verifiziert: HTTP 200 am 2026-11-30.
- Release-Signatur (base64 sha512, `openssl dgst -sha512 -sign <key> <tar.gz> | openssl base64 -A`): lag in /tmp/sig-flzcalendar.txt, öffentlich einsehbar im Store-API-Feld releases[].signature.

## 4. Store-Registrierung und -Freigabe
- App registriert über https://apps.nextcloud.com/developer/apps/new (App-ID flzcalendar, Zertifikat + ID-Signatur `echo -n "flzcalendar" | openssl dgst -sha512 -sign <key> | openssl base64 -A`).
- Store-Seite: https://apps.nextcloud.com/apps/flzcalendar -> HTTP 200 am 2026-11-30.
- Öffentliche Store-API https://apps.nextcloud.com/api/v1/apps.json listet flzcalendar mit Release version=0.15.0-rc.2, rawPlatformVersionSpec ">=33 <=35", licenses=["agpl"], isNightly=false, signatureDigest=sha512, created=2026-11-30T15:58:37.732068Z.
- Freigabe-Zeitpunkt: 2026-11-30T15:58:37.732068Z (Eintrag in apps.json = freigegeben).

## 5. Nightly vs. Stable
- Aktuelles Release ist isNightly=false -> Stable-Kanal. Nightly-/Dev-Kanal später über separat freigegebene Nightly-Releases (Store-UI-Kennzeichnung bzw. Dev-Versionsschema); noch nicht eingerichtet, bewusst offen.

## 6. Reproduktionsbefehle
- Alle Kommandos aus Abschnitt 2-4 als kopierbare Befehlsblöcke.

## 7. Stabile Version 0.15.0 (2026-11-30)
- Version in appinfo/info.xml auf 0.15.0 erhöht (Nachfolger der rc-Version), CHANGELOG ergänzt, PR gemerged (Commit 98fdbdf).
- Signiertes Stable-Paket: GitHub-Release v0.15.0 in Filzmann/nextcloud-flzcalendar:
  https://github.com/Filzmann/nextcloud-flzcalendar/releases/download/v0.15.0/flzcalendar-store-flzcalendar-stable-1-signed.tar.gz (HTTP 200 verifiziert)
- SHA-256: f76bfae7e246634c405e808c61ebf7262732d60a61131e33bd9fe1ea4d2be18b
- Release-Signatur (base64 sha512): /tmp/sig-flzcalendar-stable.txt
- Signierung korrekt über das entpackte App-Verzeichnis (unpräfixierte Hash-Keys); `occ integrity:check-app flzcalendar --path=<entpackt>` Exit 0.
- Store-Formular: neues Release 0.15.0, NC 33–35, URL + Signatur wie oben. Stable (kein „-" im Versionsstring) → auf Stable-Channel-Instanzen sichtbar.

## 8. Patch-Release 0.15.1 (2026-12-01) — Provider-Missing-Guards + Standalone-Degrade
- Version in appinfo/info.xml auf 0.15.1 erhöht, CHANGELOG ergänzt, PR #28 gemerged.
- Guards gegen fehlende/alte `flz_organization` (PR #25, Seam `providerAvailable()` wegen 85 %-Coverage-Gate mit CI-Provider-Checkout); Wochen-/Monatsansicht degradiert ohne Ferienkalender-Provider auf leere `holidayCalendars` (PR #26, HTTP 200 statt 400/500).
- DDEV-Standalone-Nachweis: ohne Provider-Apps alle Seiten/APIs HTTP 200, cron fehlerfrei, 0 Log-Fehler.
- Signiertes Patch-Paket: GitHub-Release v0.15.1 in Filzmann/nextcloud-flzcalendar:
  https://github.com/Filzmann/nextcloud-flzcalendar/releases/download/v0.15.1/flzcalendar-store-flzcalendar-stable-2-signed.tar.gz (HTTP 200 verifiziert)
- SHA-256: 73cc63d7446ba2975dad23cfb5d0b74453e33b752631632ad6042ed78b568605
- Release-Signatur (base64 sha512, gegen flzcalendar.crt verifiziert): /tmp/storesign2/dist/flzcalendar-store-flzcalendar-stable-2-signed.tar.gz.sig
- Store-Upload via API (JSON): HTTP 200 am 2026-12-01; Store-Seite apps/flzcalendar listet 0.15.0 + 0.15.1. apps.json-CDN puffert (max-age 14400s).
- Production-Regel: ADR 0005 im Parent (keine breaking changes ab Store-Release).

## 9. Patch-Release 0.15.3 (2026-12-03)
- Version 0.15.3 in `appinfo/info.xml`, CHANGELOG ergänzt; Commit 8f83503 auf Branch `release/flzcalendar-0.15.3` (gepusht, PR #34 offen — main ist per Branch-Protection PR-pflichtig).
- Inhalt: Handbuch-Screenshots inkl. Meetinglücke-Dialog gegen echte DDEV-Ansichten ausgetauscht (docs-only, rückwärtskompatibel).
- Store-Kandidat: `dist/flzcalendar-store-0.15.3.tar.gz` (Gate grün); signiert `dist/flzcalendar-store-v0.15.3-signed.tar.gz`, SHA-256 `b2fa52b5647a3b12cc6d3a1c7af95ebf42597983f87b631dcf90a2ccb15b608b`; signature.json 163 Hashes; `occ integrity:check-app` Exit 0 + manuell sha512 163/163.
- GitHub-Release v0.15.3 (Commit 8f83503): https://github.com/Filzmann/nextcloud-flzcalendar/releases/download/v0.15.3/flzcalendar-store-v0.15.3-signed.tar.gz (HTTP 200 verifiziert).
- Store-Upload: POST /api/v1/apps/releases (JSON) → HTTP 201 am 2026-12-03; Store-Seite apps/flzcalendar listet 0.15.3.

## 10. Patch-Release 0.15.5 (2026-12-04) — Standalone-Drehung + Demo-Seed-Fix
- Version 0.15.5 in `appinfo/info.xml`, CHANGELOG ergänzt; Commit c329b34 auf Branch `feat/store-auftritt` (gepusht).
- Inhalt: Ohne `flz_organization` (Provider-Status MISSING/DISABLED) sehen alle eingeloggten Konten alle Kalender und verwalten eigene Eintraege; Einschraenkung ueber Nextcloud-App-Gruppen. Mit org rollen-/bereichsbasierte Filter + Hierarchie. Demo-Seed-Crash ohne Org-Provider behoben (withOverride-Seam in DemoFixtureCatalog). Red-Green nachgewiesen; Clean-Instanz verifiziert (week/range 200 mit 30 Personen, meeting-gaps 200). Store-Text de/en nennt das Standalone-Verhalten.
- Store-Kandidat: `dist/flzcalendar-store-0.15.5.tar.gz` (Gate gruen, Commit c329b34), SHA-256 `f95ce38f740871edf7a04f5d99748bceb70c7d4afc6ce8c648ec35fbfebb9103`; Evidence `dist/flzcalendar-store-0.15.5.evidence.json`.
- Signierung auf Clean-Instanz (nc-compat-reserved, NC 35.0.3.2): `occ integrity:sign-app --path --privateKey --certificate` (Zertifikat CN=flzcalendar aus ~/.nextcloud/certificates); signiertes Paket `dist/flzcalendar-store-v0.15.5-signed.tar.gz`, SHA-256 `6812fbf02e4cd3f7d590b297b429466028e4662ce0deae06aecfcea5583c4f8e`; signature.json 169 Hashes, manuell sha512 169/169 verifiziert, `occ integrity:check-app` Exit 0. Private Key lag nur in /tmp der Instanz und wurde entfernt.
- Release-Signatur (base64 sha512, gegen flzcalendar.crt verifiziert: "Verified OK"): /tmp/sig-flzcalendar-v0.15.5.txt
- GitHub-Release v0.15.5 (Commit c329b34): https://github.com/Filzmann/nextcloud-flzcalendar/releases/download/v0.15.5/flzcalendar-store-v0.15.5-signed.tar.gz (HTTP 200 verifiziert).
- Store-Upload: POST /api/v1/apps/releases (JSON download+signature, Account-API-Token) -> HTTP 201 am 2026-12-04; Store-Seite apps/flzcalendar listet 0.15.5.
