# LASABRO Meeting raw-key repair — Bundle 37

## What this patch fixes

The supplied source archive contains Meeting/Event/Minutes/Follow-up React screens which call `useTranslation()` with flat keys. The Enterprise i18n loader uses `keySeparator: false` and automatically loads `bundle*.ts` files. A source comparison found 157 statically referenced keys absent from the frontend dictionaries (156 `meet.*` keys and `fu.menu`). The patch adds those entries and explicit translations for the dynamic lookup families (meeting status, RSVP, agenda status, meeting type, priority, attendance status, role, recurrence and list view).

## Install

Copy these files into:

`C:\laragon\www\lasabro\editions\enterprise\web\src\i18n\`

- `bundle37.ts`
- `bundle37.test.ts`

Do not edit `index.ts`: it already discovers `bundle*.ts` through `import.meta.glob`, and `bundleOrder()` loads later bundles after earlier ones.

## Verify (PowerShell)

```powershell
cd C:\laragon\www\lasabro\editions\enterprise\web
npm test -- --run src/i18n/bundle37.test.ts
npm run typecheck
npm run build
```

Then hard-refresh the browser (Ctrl+F5), switch between English, French, Kinyarwanda and Kiswahili, and revisit Meetings, Meeting details, Attendance, Rooms, Minutes, Follow-ups and Events. Existing translations remain unchanged. Newly added static labels use the configured English fallback in French/Kinyarwanda/Kiswahili; dynamic lookup values are localized. Native translations for the remaining static labels should be completed and reviewed as a follow-up.

## Scope

This is a frontend translation repair. It does not move existing Enterprise screens into a separate npm plugin package and does not change Laravel backend language files.
