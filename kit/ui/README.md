# @lasabro/ui

Shared building blocks for the web side of a LASABRO edition built with React and Mantine: the API client (`api/client`), the signed-in user (`auth/AuthContext`), lookups, formatting, rich text and the components every plugin screen uses (`components/PageHeader`, `DataList`, `StatusBadge`, ...). Web plugin packages (`@lasabro/<plugin>-react`) import from here and never from the edition.

Import by path, for example `import { api } from '@lasabro/ui/api/client'`.
