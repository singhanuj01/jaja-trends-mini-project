<template>
    <aside class="db-sidebar">
        <div class="db-sidebar-header">
            <router-link class="w-24" :to="{ name: 'frontend.home' }">
                <img :src="setting.theme_logo" alt="logo">
            </router-link>
            <button class="fa-solid fa-xmark xmark-btn close-db-menu"></button>
        </div>
        <nav class="db-sidebar-nav">
            <ul class="db-sidebar-nav-list" v-if="menus.length > 0" v-for="menu in displayMenus" :key="menu">
                <li class="db-sidebar-nav-item" v-if="menu.url === '#'">
                    <a href="javascript:void(0);" class="db-sidebar-nav-title">
                        {{ $t('menu.' + menu.language) }}
                    </a>
                </li>

                <li class="db-sidebar-nav-item" v-else>
                    <router-link :to="'/admin/' + menu.url" class="db-sidebar-nav-menu">
                        <i class="text-sm" :class="menu.icon"></i>
                        <span class="text-base flex-auto">{{ $t('menu.' + menu.language) }}</span>
                    </router-link>
                </li>

                <li class="db-sidebar-nav-item" v-if="menu.children" v-for="children in menu.children">
                    <router-link :to="'/admin/' + children.url" class="db-sidebar-nav-menu">
                        <i class="text-sm" :class="children.icon"></i>
                        <span class="text-base flex-auto">{{ $t('menu.' + children.language) }}</span>
                    </router-link>
                </li>
            </ul>
        </nav>
    </aside>
</template>

<script>
export default {
    name: "BackendMenuComponent",
    data: function () {
        return {
            activeParentId: 1,
            activeChildId: 0
        }
    },
    computed: {
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
        menus: function () {
            return this.$store.getters.authMenu;
        },
        displayMenus: function () {
            return this.menus.map((menu) => {
                let item = { ...menu };
                if (item.children) {
                    let children = [...item.children];
                    let pnd = children.find((child) => child.url === "pnd") || {
                        url: "pnd",
                        icon: "lab lab-line-items",
                        language: "pnd",
                    };

                    children = children.filter((child) => child.url !== "pnd");
                    const productIndex = children.findIndex((child) => child.url === "products");
                    if (productIndex !== -1) {
                        children.splice(productIndex + 1, 0, pnd);
                    }

                    const purchaseIndex = children.findIndex((child) => child.url === "purchase");
                    if (purchaseIndex !== -1) {
                        const injected = [
                            {
                                url: "purchase/suppliers",
                                icon: "lab lab-line-list",
                                language: "supplier_ledger",
                            },
                            {
                                url: "purchase/goods-return",
                                icon: "lab lab-line-return",
                                language: "goods_return",
                            },
                        ];

                        injected.reverse().forEach((entry) => {
                            if (!children.some((child) => child.url === entry.url)) {
                                children.splice(purchaseIndex + 1, 0, entry);
                            }
                        });
                    }
                    item.children = children;
                }
                return item;
            });
        }
    }
}
</script>
