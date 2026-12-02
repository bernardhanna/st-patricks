<?php
/**
 * Navbar
 * - Removes all Vue attributes
 * - Uses Navi for menus
 * - Keeps Alpine store and template parts
 * - Buttons + search controlled via ACF options
 */

$logo_id  = get_theme_mod('custom_logo');
$logo_url = $logo_id ? wp_get_attachment_image_url($logo_id, 'full') : '';
$logo_alt = trim((string) ($logo_id ? get_post_meta($logo_id, '_wp_attachment_image_alt', true) : ''));
if ($logo_alt === '') {
  $logo_alt = get_bloginfo('name') ?: "St Patrick's Mental Health Services";
}

$nav_settings      = get_field('navigation_settings_start', 'option') ?: [];
$enable_search     = ! empty($nav_settings['enable_search']);
$help_btn          = matrix_canonical_cta_link($nav_settings['looking_help_button'] ?? null);   // ACF link array
$referral_btn      = $nav_settings['referral_button'] ?? null;       // ACF link array

// Map dropdown images to menu item IDs
$dropdown_image_map = [];
if (! empty($nav_settings['dropdown_images'])) {
  foreach ($nav_settings['dropdown_images'] as $row) {
    $mid = $row['menu_item'] ?? null;
    $img = $row['image']     ?? null;
    if ($mid && ! empty($img['url'])) {
      $dropdown_image_map[(int) $mid] = $img;
    }
  }
}

use Log1x\Navi\Navi;
$primary_navigation = Navi::make()->build('primary');
if (function_exists('matrix_normalize_navi_menu_targets') && $primary_navigation->isNotEmpty()) {
    matrix_normalize_navi_menu_targets($primary_navigation->toArray());
}
?>

<!-- Alpine store (once) -->
<script>
function matrixSyncSiteHeaderHeight() {
  var header = document.getElementById('site-nav');
  if (!header) return;
  document.documentElement.style.setProperty('--site-header-height', header.offsetHeight + 'px');
  matrixSyncNavMegaPointer();
}

function matrixSyncNavMegaPointer() {
  if (typeof Alpine === 'undefined' || typeof Alpine.store !== 'function') return;
  var store = Alpine.store('navMega');
  if (store && store.activeKey && typeof store.syncPointer === 'function') {
    store.syncPointer(store.activeKey);
  }
}

function matrixSyncMobileNavChrome(open) {
  document.body.style.overflow = open ? 'hidden' : '';
  if (typeof jQuery === 'undefined' || !jQuery.fn || !jQuery.fn.slick) {
    return;
  }
  jQuery('.hero-slider-container.slick-initialized').each(function () {
    if (open) {
      jQuery(this).slick('slickPause');
      return;
    }
    var sliderId = this.getAttribute('data-slider-id') || '';
    var userPaused = sliderId && document.querySelector('#' + sliderId + ' .slider-pause.is-paused');
    if (!userPaused) {
      jQuery(this).slick('slickPlay');
    }
  });
}

function matrixDismissOpenNavOnScroll() {
  if (typeof Alpine !== 'undefined' && typeof Alpine.store === 'function') {
    var mega = Alpine.store('navMega');
    if (mega) {
      // Scrolling under a stationary pointer re-fires mouseenter on the sticky bar,
      // which re-opens the panel straight away. Stay shut until the scroll settles.
      mega.hoverSuppressed = true;
      if (mega.activeKey) {
        mega.close();
      }
      // Release once scrolling stops so hover works again without needing a mousemove.
      clearTimeout(window.matrixNavScrollReleaseTimer);
      window.matrixNavScrollReleaseTimer = setTimeout(function () {
        mega.hoverSuppressed = false;
      }, 250);
    }
  }
  window.dispatchEvent(new CustomEvent('matrix-nav-scroll-dismiss', { bubbles: true }));
}

document.addEventListener('DOMContentLoaded', matrixSyncSiteHeaderHeight);
window.addEventListener('resize', matrixSyncSiteHeaderHeight);
window.addEventListener('scroll', function () {
  matrixSyncSiteHeaderHeight();
  matrixDismissOpenNavOnScroll();
}, { passive: true });

document.addEventListener('alpine:init', () => {
  if (!Alpine.store('nav')) Alpine.store('nav', { open: false });
  Alpine.store('navMega', {
    activeKey: null,
    pointerLeft: 0,
    closeTimer: null,
    hoverSuppressed: false,
    open(key) {
      if (this.hoverSuppressed) {
        return;
      }
      clearTimeout(this.closeTimer);
      this.closeTimer = null;
      matrixSyncSiteHeaderHeight();
      this.activeKey = key;
      requestAnimationFrame(() => this.syncPointer(key));
    },
    close() {
      clearTimeout(this.closeTimer);
      this.closeTimer = null;
      this.activeKey = null;
    },
    toggle(key) {
      if (this.activeKey === key) {
        this.close();
        return;
      }
      this.open(key);
    },
    syncPointer(key) {
      const triggerKey = key || this.activeKey;
      if (!triggerKey) return;
      const trigger = document.querySelector('[data-nav-mega-trigger="' + triggerKey + '"]');
      if (!trigger) return;
      const rect = trigger.getBoundingClientRect();
      this.pointerLeft = rect.left + (rect.width / 2);
    },
    cancelClose() {
      clearTimeout(this.closeTimer);
      this.closeTimer = null;
    },
    scheduleClose(key) {
      clearTimeout(this.closeTimer);
      this.closeTimer = setTimeout(() => {
        if (this.activeKey === key) {
          this.activeKey = null;
        }
      }, 600);
    },
    isWithinNavMegaZone(target) {
      if (!target || typeof target.closest !== 'function') {
        return false;
      }

      return Boolean(target.closest('#site-nav'));
    },
    isWithinActiveMega(target, key) {
      if (!target || typeof target.closest !== 'function' || !key) {
        return false;
      }

      const trigger = document.querySelector('[data-nav-mega-trigger="' + key + '"]');
      if (trigger && (trigger === target || trigger.contains(target))) {
        return true;
      }

      const panel = document.querySelector('[data-nav-mega-key="' + key + '"]');
      if (panel && (panel === target || panel.contains(target))) {
        return true;
      }

      return false;
    },
    scheduleCloseFrom(event, key) {
      if (this.isWithinActiveMega(event?.relatedTarget, key)) {
        return;
      }

      this.scheduleClose(key);
    },
    closeFromFocusOut(event, key) {
      // Keyboard: close as soon as focus leaves this trigger + its panel.
      // Do not treat the whole header as "inside" or the menu stays stuck open.
      if (this.isWithinActiveMega(event?.relatedTarget, key)) {
        return;
      }

      clearTimeout(this.closeTimer);
      this.closeTimer = null;
      if (this.activeKey === key) {
        this.activeKey = null;
      }
    },
    scheduleCloseFromEvent(event) {
      if (this.isWithinNavMegaZone(event?.relatedTarget)) {
        return;
      }

      if (this.activeKey) {
        this.scheduleClose(this.activeKey);
      }
    },
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const store = Alpine.store('navMega');
    if (store && store.activeKey) {
      store.close();
    }
  });
  // Click anywhere outside the header closes an open mega panel (reliable close
  // that does not depend on the pointer leaving the bar).
  document.addEventListener('click', (event) => {
    const store = Alpine.store('navMega');
    if (!store || !store.activeKey) return;
    if (store.isWithinNavMegaZone(event.target)) return;
    store.close();
  }, true);
  // Release the scroll suppression as soon as the pointer/keyboard moves again.
  const matrixReleaseHoverSuppress = () => {
    const mega = Alpine.store('navMega');
    if (mega && mega.hoverSuppressed) {
      mega.hoverSuppressed = false;
    }
  };
  window.addEventListener('mousemove', matrixReleaseHoverSuppress, { passive: true });
  window.addEventListener('pointerdown', matrixReleaseHoverSuppress, { passive: true });
  window.addEventListener('keydown', matrixReleaseHoverSuppress);

  Alpine.data('navbarSearch', () => ({
    searchOpen: false,
    query: '',
    results: [],
    loading: false,
    error: '',
    abortController: null,
    searchTimeout: null,
    faqLinks: [
      { title: 'Healthcare FAQs', url: '<?php echo esc_url( home_url( '/healthcare-professionals/frequently-asked-questions/' ) ); ?>' },
      { title: 'Our locations and parking', url: '<?php echo esc_url( home_url( '/about-us/our-locations/' ) ); ?>' },
      { title: 'Service Users FAQs', url: '<?php echo esc_url( home_url( '/service-users-and-visitors/frequently-asked-questions-faqs/' ) ); ?>' },
      { title: 'Make a payment', url: 'https://buy.stripe.com/aFa4gy8Yide50e9erjbwk00', target: '_blank' },
    ],

    openSearch() {
      this.searchOpen = true;
      this.$nextTick(() => {
        if (this.$refs.searchInput) this.$refs.searchInput.focus();
      });
    },

    toggleSearch() {
      if (this.searchOpen) {
        this.closeSearch();
        return;
      }

      this.openSearch();
    },

    closeSearch() {
      this.searchOpen = false;
      this.clearSearch(false);
    },

    clearSearch(keepFocus = true) {
      this.query = '';
      this.results = [];
      this.error = '';
      this.loading = false;
      if (this.abortController) {
        this.abortController.abort();
        this.abortController = null;
      }
      if (keepFocus) {
        this.$nextTick(() => {
          if (this.$refs.searchInput) this.$refs.searchInput.focus();
        });
      }
    },

    handleQueryChange() {
      if (this.searchTimeout) clearTimeout(this.searchTimeout);
      const term = this.query.trim();
      if (term.length < 2) {
        this.results = [];
        this.error = '';
        this.loading = false;
        if (this.abortController) {
          this.abortController.abort();
          this.abortController = null;
        }
        return;
      }
      this.searchTimeout = setTimeout(() => this.fetchResults(term), 220);
    },

    async fetchResults(term) {
      if (this.abortController) this.abortController.abort();
      this.abortController = new AbortController();
      this.loading = true;
      this.error = '';
      try {
        const url = `${window.location.origin}/wp-json/wp/v2/search?search=${encodeURIComponent(term)}&per_page=8&type=post&subtype=post,page`;
        const res = await fetch(url, {
          signal: this.abortController.signal,
          headers: { 'Accept': 'application/json' },
        });
        if (!res.ok) throw new Error(`Search failed (${res.status})`);
        const data = await res.json();
        this.results = Array.isArray(data) ? data : [];
      } catch (err) {
        if (err.name !== 'AbortError') {
          this.error = 'Could not load search results.';
          this.results = [];
        }
      } finally {
        this.loading = false;
      }
    },

    submitSearch() {
      const term = this.query.trim();
      if (!term) return;
      window.location.href = `${window.location.origin}/search/?s=${encodeURIComponent(term)}`;
    },
  }));
});
</script>

<section
  id="site-nav"
  x-data="navbarSearch()"
  x-init="window.addEventListener('resize', () => { if (window.innerWidth < 1280) { closeSearch() } if (window.innerWidth >= 1280) { $store.nav.open = false } })"
  x-effect="matrixSyncMobileNavChrome($store.nav.open)"
  class="overflow-visible bg-white"
  @matrix-nav-scroll-dismiss.window="searchOpen && closeSearch(); if ($store.nav.open) { $store.nav.open = false }"
  @open-navbar-search="openSearch()"
  @mouseenter="$store.navMega.cancelClose()"
  @mouseleave="$store.navMega.scheduleCloseFromEvent($event)"
>
  <?php get_template_part('template-parts/header/topbar'); ?>

  <!-- WHITE BAR -->
  <nav
  class="spmhs-main-nav box-border flex overflow-visible relative justify-between items-center p-6 mx-auto w-full bg-white shadow-x font-primary max-lg:px-4 max-lg:py-3 lg:px-5 max-w-container"
  aria-label="Main navigation"
  @mouseenter="$store.navMega.cancelClose()"
>
  <!-- Logo -->
  <div class="flex relative z-10 items-center">
    <a href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?> - Go to homepage">
      <?php if ($logo_url) : ?>
        <img
          src="<?php echo esc_url($logo_url); ?>"
          alt="<?php echo esc_attr($logo_alt); ?>"
          class="h-[46px] w-[180px] object-contain max-md:w-40 max-md:h-[41px] max-sm:h-9 max-sm:w-[140px]"
        />
      <?php else : ?>
        <span class="text-xl font-bold text-slate-800"><?php echo esc_html(get_bloginfo('name')); ?></span>
      <?php endif; ?>
    </a>
  </div>

  <!-- Desktop Navigation -->
  <?php if ($primary_navigation->isNotEmpty()) : ?>
    <?php $primary_nav_items = $primary_navigation->toArray(); ?>
    <ul
      id="primary-menu"
      class="hidden relative z-[80] shrink-0 gap-0.5 items-center xl:gap-1 xl:flex"
      role="menubar"
      @mouseenter="$store.navMega.cancelClose()"
    >
      <?php foreach ($primary_nav_items as $index => $item) : ?>
        <?php $mega_menu_key = matrix_get_nav_mega_menu_key($index); ?>
        <li
          class="relative py-2 <?php echo esc_attr($item->classes); ?> <?php echo $item->active ? 'current-item' : ''; ?>"
          role="none"
          <?php if ($item->children) : ?>
            <?php matrix_render_nav_mega_menu_trigger_attrs($index); ?>
          <?php endif; ?>
        >
          <a
            href="<?php echo esc_url($item->url); ?>"
            class="flex gap-1 items-center px-1.5 py-1 text-sm font-semibold leading-5 whitespace-nowrap rounded text-[#08284B] hover:text-[#024B79] focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary cursor-pointer xl:px-2"
            role="menuitem"
            aria-haspopup="<?php echo $item->children ? 'true' : 'false'; ?>"
            <?php echo function_exists('matrix_html_target_attrs') ? matrix_html_target_attrs((string) ($item->target ?? '')) : ''; ?>
            <?php if ($item->children) : ?>
              @mouseenter="$store.navMega.open('<?php echo esc_attr($mega_menu_key); ?>')"
              :aria-expanded="$store.navMega.activeKey === '<?php echo esc_attr($mega_menu_key); ?>' ? 'true' : 'false'"
            <?php else : ?>
              aria-expanded="false"
            <?php endif; ?>
          >
            <span><?php echo esc_html($item->label); ?><?php echo function_exists('matrix_new_tab_announcement_html') ? matrix_new_tab_announcement_html((string) ($item->target ?? '')) : ''; ?></span>

            <?php if ($item->children) : ?>
              <svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true" class="mt-0.5">
                <path d="M2 4L6 8L10 4" stroke="black" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            <?php endif; ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>

    <div class="hidden xl:contents" aria-hidden="true">
      <?php foreach ($primary_nav_items as $index => $item) : ?>
        <?php if (! $item->children) : ?>
          <?php continue; ?>
        <?php endif; ?>
        <?php
        $mega_menu_config = matrix_get_nav_mega_menu_config((string) $item->label);

        if ($mega_menu_config !== null) {
            matrix_render_nav_mega_menu($item, $index, $mega_menu_config);
        } else {
            get_template_part('template-parts/header/navbar/dropdown', null, [
                'item'   => $item,
                'index'  => $index,
                'images' => $dropdown_image_map,
            ]);
        }
        ?>
      <?php endforeach; ?>
    </div>

    <div
      class="pointer-events-none fixed top-[var(--site-header-height,8.5rem)] z-[76] hidden xl:block"
      style="top: var(--site-header-height, 8.5rem);"
      x-show="$store.navMega.activeKey"
      x-cloak
      :style="'left:' + $store.navMega.pointerLeft + 'px;'"
      aria-hidden="true"
    >
      <?php matrix_render_nav_mega_menu_pointer_graphic(); ?>
    </div>
  <?php endif; ?>

  <!-- Right Side: Search + Buttons + Mobile trigger -->
  <div class="flex gap-2 items-center shrink-0 xl:gap-4">
    <!-- Search -->
    <?php if ($enable_search) : ?>
      <div
        class="relative hidden shrink-0 xl:block"
        @click.outside="closeSearch()"
        @keydown.escape.window="searchOpen && closeSearch()"
      >
        <button
          type="button"
          class="flex items-center justify-center w-[31px] h-[31px] p-0 rounded-[15.5px] hover:bg-gray-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary"
          @click.prevent="toggleSearch()"
          :aria-expanded="searchOpen ? 'true' : 'false'"
          aria-controls="navbar-search-panel"
          aria-label="Open search"
        >
          <svg width="31" height="31" viewBox="0 0 31 31" fill="none" aria-hidden="true">
            <path d="M22.5 14.5C22.5 18.9183 18.9183 22.5 14.5 22.5C10.0817 22.5 6.5 18.9183 6.5 14.5C6.5 10.0817 10.0817 6.5 14.5 6.5C18.9183 6.5 22.5 10.0817 22.5 14.5Z" stroke="#08284B" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M24.5 24.5L20.15 20.15" stroke="#08284B" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </button>

        <div
          id="navbar-search-panel"
          x-show="searchOpen"
          x-cloak
          x-transition:enter="transition ease-out duration-200"
          x-transition:enter-start="opacity-0 -translate-y-1"
          x-transition:enter-end="opacity-100 translate-y-0"
          x-transition:leave="transition ease-in duration-150"
          x-transition:leave-start="opacity-100 translate-y-0"
          x-transition:leave-end="opacity-0 -translate-y-1"
          class="absolute right-0 top-full z-[90] mt-2 w-[536px] max-w-[calc(100vw-2rem)] overflow-hidden rounded-lg border border-slate-200 bg-white shadow-md"
          role="search"
          aria-labelledby="navbar-search-title"
        >
          <span id="navbar-search-title" class="sr-only">Search and FAQ</span>

          <form role="search" class="flex gap-2 items-center px-3 py-2.5" @submit.prevent="submitSearch()">
            <label for="navbar-search-input" class="sr-only">Search by keyword, symptom, or page</label>
            <input
              id="navbar-search-input"
              x-ref="searchInput"
              x-model="query"
              @input="handleQueryChange()"
              type="text"
              placeholder="Search by keyword, symptom, or page"
              class="flex-1 min-w-0 px-1 text-sm leading-5 bg-transparent border-0 text-slate-950 placeholder:text-slate-950/50 focus:outline-none focus:ring-0"
            />

            <button
              type="submit"
              class="flex flex-shrink-0 gap-2 items-center px-3 h-9 text-sm font-medium leading-6 text-white whitespace-nowrap rounded-md transition-colors bg-[#024B79] hover:bg-[#013A5E] focus-visible:bg-[#013A5E] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary"
              aria-label="Search"
            >
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M11 19C15.4183 19 19 15.4183 19 11C19 6.58172 15.4183 3 11 3C6.58172 3 3 6.58172 3 11C3 15.4183 6.58172 19 11 19Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M21 21L16.65 16.65" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <span>Search</span>
            </button>

            <button
              type="button"
              class="flex flex-shrink-0 justify-center items-center w-8 h-8 rounded transition-colors text-slate-950/50 hover:text-slate-950 hover:bg-gray-100 focus-visible:bg-gray-100 focus:outline-none"
              aria-label="Close search"
              @click="closeSearch()"
            >
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M18 6L6 18M6 6L18 18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </button>
          </form>

          <section class="max-h-[min(70vh,420px)] overflow-y-auto border-t border-slate-200 bg-white" aria-label="Search results and FAQ links">
            <template x-if="query.trim().length >= 2">
              <div>
                <div x-show="loading" class="px-3 py-2.5 text-sm text-slate-600">Searching...</div>
                <div x-show="!loading && error" class="px-3 py-2.5 text-sm text-red-600" x-text="error"></div>
                <ul x-show="!loading && !error && results.length" class="p-0 m-0 list-none">
                  <template x-for="item in results" :key="item.id + '-' + item.subtype">
                    <li>
                      <a
                        :href="item.url"
                        class="flex justify-between items-center px-3 py-2.5 w-full no-underline transition-colors hover:bg-[#F1F8F9] focus-visible:bg-[#F1F8F9] focus-visible:outline-none"
                      >
                        <span class="text-sm font-normal text-slate-950" x-text="item.title"></span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                          <path d="M9 6L15 12L9 18" stroke="#6B7280" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                      </a>
                    </li>
                  </template>
                </ul>
                <div x-show="!loading && !error && !results.length" class="px-3 py-2.5 text-sm text-slate-600">
                  No results found. Try a different keyword.
                </div>
              </div>
            </template>

            <template x-if="query.trim().length < 2">
              <nav aria-label="FAQ categories">
                <ul class="p-0 m-0 list-none">
                  <template x-for="faq in faqLinks" :key="faq.title">
                    <li>
                      <a
                        :href="faq.url"
                        :target="faq.target || '_self'"
                        :rel="faq.target === '_blank' ? 'noopener noreferrer' : null"
                        class="flex justify-between items-center px-3 py-2.5 w-full no-underline transition-colors hover:bg-[#F1F8F9] focus-visible:bg-[#F1F8F9] focus-visible:outline-none"
                      >
                        <span class="text-sm font-normal text-slate-950">
                          <span x-text="faq.title"></span>
                          <span class="sr-only" x-text="faq.target === '_blank' ? ' (opens in a new tab)' : ''"></span>
                        </span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                          <path d="M9 6L15 12L9 18" stroke="#6B7280" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                      </a>
                    </li>
                  </template>
                </ul>
              </nav>
            </template>
          </section>
        </div>
      </div>
    <?php endif; ?>

    <!-- Looking for help — default: primary dark blue (Figma); hover: green via .btn:hover -->
    <?php if (!empty($help_btn['url']) && !empty($help_btn['title'])) : ?>
      <a
        href="<?php echo esc_url($help_btn['url']); ?>"
        target="<?php echo esc_attr($help_btn['target'] ?: '_self'); ?>"
        class="hidden btn gap-2 items-center px-3 h-9 bg-[#024B79] text-white whitespace-nowrap rounded-md transition-colors shrink-0 lg:flex focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#024B79]"
        aria-label="<?php echo esc_attr($help_btn['title']); ?>"
      >
        <span class="text-sm font-medium leading-6 text-current">
          <?php echo esc_html($help_btn['title']); ?>
        </span>
      </a>
    <?php endif; ?>

    <!-- Make a referral -->
    <?php if (!empty($referral_btn['url']) && !empty($referral_btn['title'])) : ?>
      <a
        href="<?php echo esc_url($referral_btn['url']); ?>"
        target="<?php echo esc_attr($referral_btn['target'] ?: '_self'); ?>"
        class="hidden btn items-center px-3 h-9 rounded-md border border-[#024B79] text-[#08284B] whitespace-nowrap transition-colors shrink-0 mob:flex focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary"
        aria-label="<?php echo esc_attr($referral_btn['title']); ?>"
      >
        <span class="text-sm font-medium leading-6 text-current">
          <?php echo esc_html($referral_btn['title']); ?>
        </span>
      </a>
    <?php endif; ?>

    <!-- Mobile / off-canvas (unchanged placement) -->
    <?php get_template_part('template-parts/header/navbar/mobile'); ?>
  </div>
</nav>
</section>
