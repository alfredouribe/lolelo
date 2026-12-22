export type AuthData = {
user: AuthUserData | null,
};
export type AuthUserData = {
id: number,
name: string,
email: string,
avatarUrl: string | null,
locale: Locale,
};
export type CodeDiagnosticData = {
severity: DiagnosticSeverity,
source: CodeSource,
line: number,
column: number,
code: string,
message: string,
};
export type CodeRevisionData = {
id: number,
createdAt: string,
html: string,
css: string,
};
export type CodeRevisionSummaryData = {
id: number,
createdAt: string,
sizeBytes: number,
};
export type CodeSource = 'html' | 'css';
export type CodeStarterData = {
slug: TemplateSlug,
name: string,
html: string,
css: string,
};
export type CursorPaginatedDataCollection<TKey, TValue> = CursorPaginator<TKey, TValue>;
export type CursorPaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
path: string,
per_page: number,
next_cursor: string | null,
next_page_url: string | null,
prev_cursor: string | null,
prev_page_url: string | null,
},
};
export type CursorPaginatorInterface<TKey, TValue> = CursorPaginator<TKey, TValue>;
export type CustomPreviewData = {
html: string | null,
css: string | null,
diagnostics: CodeDiagnosticData[],
variables: WidgetVariablesData,
};
export type CustomPreviewRequestData = {
html: string,
css: string,
locale: Locale,
source: CustomPreviewSource,
sample: CustomPreviewSample | null,
gameName: string | null,
tagLine: string | null,
platform: Platform | null,
queue: Queue | null,
};
export type CustomPreviewSample = 'ranked' | 'apex' | 'unranked' | 'losing';
export type CustomPreviewSource = 'sample' | 'player';
export type DashboardPageData = {
widgets: WidgetSummaryData[],
limits: LimitsData,
};
export type DiagnosticSeverity = 'error' | 'warning';
export type Division = 'I' | 'II' | 'III' | 'IV';
export type ErrorCode = 'VALIDATION_FAILED' | 'UNAUTHENTICATED' | 'RATE_LIMITED' | 'WIDGET_NOT_FOUND' | 'RIOT_ACCOUNT_NOT_FOUND' | 'WIDGET_LIMIT_REACHED' | 'RIOT_RATE_LIMITED' | 'RIOT_UNAVAILABLE' | 'CUSTOM_CODE_DISABLED' | 'TEMPLATE_INVALID';
export type ErrorData = {
code: ErrorCode,
message: string,
retryAfter: number | null,
};
export type FlashData = {
success: string | null,
error: string | null,
};
export type FontFamily = 'inter' | 'montserrat' | 'poppins' | 'roboto_mono' | 'bebas_neue';
export type LandingPageData = {
platforms: PlatformOptionData[],
defaultPlatform: Platform,
templates: TemplateSummaryData[],
sampleVariables: WidgetVariablesData,
};
export type LengthAwarePaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
total: number,
current_page: number,
first_page_url: string,
from: number | null,
last_page: number,
last_page_url: string,
next_page_url: string | null,
path: string,
per_page: number,
prev_page_url: string | null,
to: number | null,
},
};
export type LengthAwarePaginatorInterface<TKey, TValue> = LengthAwarePaginator<TKey, TValue>;
export type LimitsData = {
maxWidgets: number,
widgetsCount: number,
};
export type Locale = 'es' | 'en';
export type PaginatedDataCollection<TKey, TValue> = LengthAwarePaginator<TKey, TValue>;
export type Platform = 'LA1' | 'LA2' | 'NA1' | 'BR1' | 'EUW1' | 'EUN1' | 'TR1' | 'RU' | 'ME1' | 'KR' | 'JP1' | 'OC1' | 'SG2' | 'TW2' | 'VN2';
export type PlatformOptionData = {
value: Platform,
label: string,
region: RiotRegion,
};
export type PlayerData = {
riotId: string,
gameName: string,
tagLine: string,
platform: Platform,
region: RiotRegion,
level: number | null,
iconUrl: string | null,
lastSyncedAt: string | null,
lastSyncError: ErrorCode | null,
};
export type PlayerLookupData = {
player: PlayerData,
status: WidgetStatus,
variables: WidgetVariablesData | null,
};
export type PlayerLookupQueryData = {
gameName: string,
tagLine: string,
platform: Platform,
queue: Queue,
locale: Locale | null,
};
export type ProfileDeleteData = {
confirmation: string,
};
export type ProfilePageData = {
user: AuthUserData,
locales: Locale[],
};
export type ProfileUpdateData = {
name: string,
locale: Locale,
};
export type Queue = 'RANKED_SOLO_5x5' | 'RANKED_FLEX_SR';
export type RenderBrandData = {
name: string,
host: string,
everySeconds: number,
showSeconds: number,
};
export type RiotRegion = 'americas' | 'europe' | 'asia' | 'sea';
export type SharedPropsData = {
appName: string,
locale: Locale,
auth: AuthData,
flash: FlashData,
stubs: boolean,
};
export type StreakType = 'win' | 'loss';
export type TemplateFilterDocData = {
name: string,
signature: string,
description: string,
example: string,
};
export type TemplateSlug = 'compact-line' | 'card' | 'badge-only' | 'vertical' | 'neon' | 'esports' | 'glass' | 'split' | 'clockwork' | 'abyss' | 'stripes' | 'forge' | 'circuit' | 'spectral';
export type TemplateSummaryData = {
slug: TemplateSlug,
name: string,
description: string | null,
version: number,
defaultConfig: WidgetConfigData,
};
export type TemplateVariableDocData = {
name: string,
type: TemplateVariableType,
nullable: boolean,
description: string,
example: string,
};
export type TemplateVariableType = 'string' | 'number' | 'boolean' | 'url' | 'datetime';
export type TextAlign = 'left' | 'center' | 'right';
export type Tier = 'IRON' | 'BRONZE' | 'SILVER' | 'GOLD' | 'PLATINUM' | 'EMERALD' | 'DIAMOND' | 'MASTER' | 'GRANDMASTER' | 'CHALLENGER';
export type TryPreviewRequestData = {
gameName: string,
tagLine: string,
platform: Platform,
queue: Queue,
templateSlug: TemplateSlug,
};
export type TryPreviewResponseData = {
templateSlug: TemplateSlug,
config: WidgetConfigData,
variables: WidgetVariablesData,
};
export type UpdateLocaleData = {
locale: Locale,
};
export type WidgetColorsData = {
text: string,
accent: string,
background: string,
win: string,
loss: string,
};
export type WidgetConfigData = {
visibleFields: WidgetField[],
colors: WidgetColorsData,
fontFamily: FontFamily,
size: WidgetSize,
align: TextAlign,
transparentBackground: boolean,
locale: Locale,
nameScale: number,
};
export type WidgetDetailData = {
id: string,
name: string,
mode: WidgetMode,
templateSlug: TemplateSlug | null,
player: PlayerData,
queue: Queue,
config: WidgetConfigData,
customHtml: string | null,
customCss: string | null,
codeRevision: number,
isActive: boolean,
publicUrl: string,
createdAt: string,
updatedAt: string,
};
export type WidgetField = 'icon' | 'riot_id' | 'level' | 'emblem' | 'rank' | 'lp' | 'wins_losses' | 'winrate' | 'streak' | 'queue_label';
export type WidgetFormPageData = {
widget: WidgetDetailData | null,
templates: TemplateSummaryData[],
platforms: PlatformOptionData[],
defaultPlatform: Platform,
options: WidgetOptionsData,
limits: LimitsData,
customCodeEnabled: boolean,
starters: CodeStarterData[],
revisions: CodeRevisionSummaryData[],
templateVariables: TemplateVariableDocData[],
templateFilters: TemplateFilterDocData[],
};
export type WidgetMode = 'template' | 'custom';
export type WidgetOptionsData = {
queues: Queue[],
fields: WidgetField[],
fonts: FontFamily[],
sizes: WidgetSize[],
aligns: TextAlign[],
locales: Locale[],
};
export type WidgetRenderData = {
templateSlug: TemplateSlug | null,
templateVersion: number,
config: WidgetConfigData,
status: WidgetStatus,
variables: WidgetVariablesData | null,
pollIntervalSeconds: number,
serverTime: string,
brand: RenderBrandData,
customHtml: string | null,
customCss: string | null,
customHash: string | null,
};
export type WidgetSize = 'sm' | 'md' | 'lg' | 'xl';
export type WidgetStatus = 'ok' | 'stale' | 'pending' | 'unavailable' | 'disabled';
export type WidgetSummaryData = {
id: string,
name: string,
mode: WidgetMode,
templateSlug: TemplateSlug | null,
templateName: string | null,
player: PlayerData,
queue: Queue,
isActive: boolean,
publicUrl: string,
lastViewedAt: string | null,
updatedAt: string,
};
export type WidgetUpsertData = {
name: string,
gameName: string,
tagLine: string,
platform: Platform,
templateSlug: TemplateSlug | null,
queue: Queue,
config: WidgetConfigData,
isActive: boolean,
mode: WidgetMode,
customHtml: string | null,
customCss: string | null,
};
export type WidgetVariablesData = {
summoner_name: string,
tag_line: string,
riot_id: string,
level: number | null,
icon_url: string | null,
tier: Tier | null,
division: Division | null,
lp: number | null,
rank_label: string,
emblem_url: string | null,
wins: number,
losses: number,
games: number,
winrate: number | null,
queue_label: string,
streak: number,
streak_type: StreakType | null,
session_wins: number | null,
session_losses: number | null,
session_lp_delta: number | null,
updated_at: string | null,
};
