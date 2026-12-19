import { IconLayoutKanban as IconLayoutKanbanPolish, IconClock as IconClockPolish, IconCoin as IconCoinPolish, IconFileInvoice as IconFileInvoicePolish, IconPercentage as IconPercentagePolish, IconRoute as IconRoutePolish, IconUsersGroup as IconUsersGroupPolish, IconBuildingStore as IconBuildingStorePolish, IconWorld as IconWorldPolish, IconChecklist as IconChecklistPolish, IconScale as IconScalePolish } from '@tabler/icons-react';
import {
  IconLayoutDashboard,
  IconSettings,
  IconShieldLock,
  IconUsers,
  IconKey,
  IconBuilding,
  IconId,
  IconSitemap,
  IconMapPin,
  IconAdjustments,
  IconListDetails,
  IconHistory,
  IconHandStop,
  IconStairs,
  IconDoor,
  IconArchive,
  IconBooks,
  IconHeadset,
  IconTicket,
  IconMessages,
  IconFiles,
  IconTrashX,
  IconServer2,
  IconDeviceLaptop,
  IconTruckDelivery,
  IconUserShield,
  IconAlertTriangle,
  IconClockExclamation,
  IconFolders,
  IconDoorEnter,
  IconClipboardCheck,
  IconCalendarTime,
  IconShieldCheck,
  IconScale,
  IconCalendarEvent,
  IconSchool,
  IconChecklist,
  IconDatabase,
  IconReportAnalytics,
  IconChartBar,
  IconPresentationAnalytics,
  IconSend,
  IconCircle,
  IconConfetti,
  IconShoppingCart,
  type Icon,
} from '@tabler/icons-react';

// Icon names stored in the database (menu_items.icon, widgets, lookups) resolve here.
// Add an entry whenever a later bundle seeds a new icon name.
const MAP: Record<string, Icon> = {
  IconLayoutDashboard,
  IconSettings,
  IconShieldLock,
  IconUsers,
  IconKey,
  IconBuilding,
  IconId,
  IconSitemap,
  IconMapPin,
  IconAdjustments,
  IconListDetails,
  IconHistory,
  IconHandStop,
  IconStairs,
  IconDoor,
  IconArchive,
  IconBooks,
  IconHeadset,
  IconTicket,
  IconMessages,
  IconFiles,
  IconTrashX,
  IconServer2,
  IconDeviceLaptop,
  IconTruckDelivery,
  IconUserShield,
  IconAlertTriangle,
  IconClockExclamation,
  IconFolders,
  IconDoorEnter,
  IconClipboardCheck,
  IconCalendarTime,
  IconShieldCheck,
  IconScale,
  IconCalendarEvent,
  IconSchool,
  IconChecklist,
  IconDatabase,
  IconReportAnalytics,
  IconChartBar,
  IconPresentationAnalytics,
  IconSend,
  IconConfetti,
  IconShoppingCart,
};

Object.assign(MAP, { IconLayoutKanban: IconLayoutKanbanPolish, IconClock: IconClockPolish, IconCoin: IconCoinPolish, IconFileInvoice: IconFileInvoicePolish, IconPercentage: IconPercentagePolish, IconRoute: IconRoutePolish, IconUsersGroup: IconUsersGroupPolish, IconBuildingStore: IconBuildingStorePolish, IconWorld: IconWorldPolish, IconChecklist: IconChecklistPolish, IconScale: IconScalePolish });

// Bundle 14 menu icons
import { IconTimeline, IconStars, IconUser, IconClipboardList, IconUserSearch, IconClockHour4, IconCalendarStats, IconAdjustmentsHorizontal, IconFileImport } from '@tabler/icons-react';
Object.assign(MAP, { IconTimeline, IconStars, IconUser, IconClipboardList, IconUserSearch, IconClockHour4, IconCalendarStats, IconAdjustmentsHorizontal, IconFileImport });
import { IconBeach, IconPlane, IconReceipt2 } from '@tabler/icons-react';
Object.assign(MAP, { IconBeach, IconPlane, IconReceipt2, IconConfetti, IconShoppingCart });
import { IconCoins } from '@tabler/icons-react';
Object.assign(MAP, { IconCoins });
import { IconPuzzle } from '@tabler/icons-react';
Object.assign(MAP, { IconPuzzle });

// Shipped 1.0.0 menu icon that was missing from the registry (rendered as the fallback circle).
import { IconFileText } from '@tabler/icons-react';
Object.assign(MAP, { IconFileText });

// Navigation shell and Studio icons (9.10).
import {
  IconStar, IconStarFilled, IconSearch, IconExternalLink, IconLayoutSidebar, IconLayoutSidebarLeftCollapse, IconLayoutSidebarLeftExpand,
  IconChevronLeft, IconChevronRight, IconBookmark, IconFolder, IconFile, IconLink, IconChartPie, IconCalendar, IconMail, IconPhone, IconMessage,
  IconHelp, IconInfoCircle, IconTool, IconLock, IconCloud, IconDownload, IconUpload, IconPrinter, IconReport, IconClipboard, IconBriefcase,
  IconHome, IconTruck, IconCreditCard, IconReceipt, IconTag, IconBell, IconBulb, IconFlag, IconHeart,
} from '@tabler/icons-react';
Object.assign(MAP, {
  IconStar, IconStarFilled, IconSearch, IconExternalLink, IconLayoutSidebar, IconLayoutSidebarLeftCollapse, IconLayoutSidebarLeftExpand,
  IconChevronLeft, IconChevronRight, IconBookmark, IconFolder, IconFile, IconLink, IconChartPie, IconCalendar, IconMail, IconPhone, IconMessage,
  IconHelp, IconInfoCircle, IconTool, IconLock, IconCloud, IconDownload, IconUpload, IconPrinter, IconReport, IconClipboard, IconBriefcase,
  IconHome, IconTruck, IconCreditCard, IconReceipt, IconTag, IconBell, IconBulb, IconFlag, IconHeart,
});

/** Every name the registry knows, sorted: what an icon picker offers. */
export const ICON_NAMES: string[] = Object.keys(MAP).sort();

export const iconFor = (name?: string | null): Icon => (name && MAP[name]) || IconCircle;
