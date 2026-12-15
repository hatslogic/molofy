
import { defineStore, type StateTree } from 'pinia'
import { onMounted, onScopeDispose, ref, watch } from 'vue'
import { toggleAttribute } from '@/theme/utils/helpers'

export type LayoutState = {
    skin: string
    dir: string
    theme: string
    orientation: string
    topbarColor: string
    sidenavSize: string
    sidenavColor: string
    sidenavUser: boolean
    width: string
    position: string
}

const debounce = <T extends (...args: unknown[]) => void>(
    fn: T,
    delay: number
): ((...args: Parameters<T>) => void) => {
    let timer: ReturnType<typeof setTimeout>

    return (...args: Parameters<T>) => {
        clearTimeout(timer)

        timer = setTimeout(() => {
            fn(...args)
        }, delay)
    }
}

const getSystemTheme = () => {
    if (typeof window !== 'undefined' && window.matchMedia) {
        return window.matchMedia('(prefers-color-scheme: dark)').matches
            ? 'dark'
            : 'light'
    }

    return 'light'
}
//------------------------------------------------
const INIT_STATE: LayoutState = {
    skin: 'default',
    theme: 'light',
    dir: 'ltr',
    orientation: 'vertical',
    sidenavSize: 'on-hover-active',
    sidenavColor: 'dark',
    sidenavUser: false,
    topbarColor: 'light',
    width: 'fluid',
    position: 'fixed',
}

const getQueryParams = (
    state: LayoutState
): Partial<LayoutState> => {
    if (typeof window === 'undefined') return {}

    const urlParams = new URLSearchParams(window.location.search)
    const queryParams: Partial<LayoutState> = {}

    Object.keys(state).forEach((key) => {
        const k = key as keyof LayoutState
        const value = urlParams.get(k)

        if (value !== null) {
            if (typeof state[k] === 'boolean') {
                Object.assign(queryParams, {
                    [k]: value === 'true' || value === '1',
                })
            } else {
                Object.assign(queryParams, {
                    [k]: value,
                })
            }
        }
    })

    return queryParams
}

const serializer = {
    serialize: (state: StateTree) => {
        return JSON.stringify(state.layout)
    },

    deserialize: (value: string) => {
        return { layout: JSON.parse(value) }
    },
}

export const useLayout = defineStore(
    '__THEME_CONFIG__',
    () => {
        const layout = ref<LayoutState>({ ...INIT_STATE })
        const isCustomizerOpen = ref<boolean>(false)
        const isMobileMenuOpen = ref<boolean>(false)

        // Apply saved configuration and migrate the default sidebar color.
        onMounted(() => {
            const sidenavDefaultKey = 'sidenav-color-default'

            if (
                sessionStorage.getItem(sidenavDefaultKey) !==
                INIT_STATE.sidenavColor
            ) {
                layout.value.sidenavColor = INIT_STATE.sidenavColor

                sessionStorage.setItem(
                    sidenavDefaultKey,
                    INIT_STATE.sidenavColor
                )
            }

            const topbarDefaultKey = 'topbar-color-default'

            if (
                sessionStorage.getItem(topbarDefaultKey) !==
                INIT_STATE.topbarColor
            ) {
                layout.value.topbarColor = INIT_STATE.topbarColor

                sessionStorage.setItem(
                    topbarDefaultKey,
                    INIT_STATE.topbarColor
                )
            }

            // URL parameters can override the default configuration.
            const queryConfig = getQueryParams(INIT_STATE)

            layout.value = {
                ...layout.value,
                ...queryConfig,
            }

            // Restore the saved appearance preference.
            const savedAppearance = localStorage.getItem('appearance')

            if (
                savedAppearance === 'light' ||
                savedAppearance === 'dark' ||
                savedAppearance === 'system'
            ) {
                layout.value.theme = savedAppearance
            }
        })

        const updateLayout = (
            partialSettings: Partial<LayoutState>
        ) => {
            layout.value = {
                ...layout.value,
                ...partialSettings,
            }
        }

        const toggleCustomizer = () => {
            isCustomizerOpen.value = !isCustomizerOpen.value
        }

        const toggleMobileMenu = () => {
            isMobileMenuOpen.value = !isMobileMenuOpen.value

            toggleAttribute(
                'class',
                isMobileMenuOpen.value ? 'sidebar-enable' : ''
            )
        }

        const applyAttributes = () => {
            const resolvedTheme =
                layout.value.theme === 'system'
                    ? getSystemTheme()
                    : layout.value.theme

            toggleAttribute('data-bs-theme', resolvedTheme)
            toggleAttribute('data-skin', layout.value.skin)

            toggleAttribute(
                'data-layout',
                layout.value.orientation === 'horizontal'
                    ? 'topnav'
                    : ''
            )

            toggleAttribute(
                'data-topbar-color',
                layout.value.topbarColor
            )

            toggleAttribute(
                'data-menu-color',
                layout.value.sidenavColor
            )

            toggleAttribute(
                'data-sidenav-size',
                layout.value.sidenavSize
            )

            toggleAttribute(
                'data-sidenav-user',
                layout.value.sidenavUser ? 'true' : 'false'
            )

            toggleAttribute(
                'data-layout-position',
                layout.value.position
            )

            toggleAttribute(
                'data-layout-width',
                layout.value.width
            )

            toggleAttribute('dir', layout.value.dir)
        }

        // Apply layout changes whenever the configuration changes.
        watch(
            layout,
            () => {
                applyAttributes()
            },
            { deep: true }
        )

        onMounted(() => {
            applyAttributes()
        })

        const reset = () => {
            updateLayout({ ...INIT_STATE })
        }

        const handleResize = () => {
            const width = window.innerWidth

            if (layout.value.orientation === 'vertical') {
                if (width <= 992) {
                    updateLayout({ sidenavSize: 'offcanvas' })
                } else if (
                    width <= 1140 &&
                    layout.value.sidenavSize !== 'offcanvas'
                ) {
                    updateLayout({ sidenavSize: 'condensed' })
                } else {
                    updateLayout({
                        sidenavSize: INIT_STATE.sidenavSize,
                    })
                }
            } else if (layout.value.orientation === 'horizontal') {
                if (width <= 992) {
                    updateLayout({ sidenavSize: 'offcanvas' })
                } else {
                    updateLayout({ sidenavSize: 'default' })
                }
            }
        }

        onMounted(() => {
            const debouncedResize = debounce(handleResize, 200)

            window.addEventListener('resize', debouncedResize)

            onScopeDispose(() => {
                window.removeEventListener('resize', debouncedResize)
            })
        })

        return {
            layout,
            updateLayout,
            isCustomizerOpen,
            toggleCustomizer,
            isMobileMenuOpen,
            toggleMobileMenu,
            reset,
        }
    },
    {
        persist:
            typeof window !== 'undefined'
                ? {
                    storage: window.sessionStorage,
                    serializer,
                }
                : false,
    }
)
