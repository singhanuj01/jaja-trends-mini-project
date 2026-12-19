import axios from "axios";
import appService from "../../services/appService";

export const subscriber = {
    namespaced: true,
    state: {
        lists: [],
        campaigns: [],
        campaignCustomers: [],
        page: {},
        campaignPage: {},
        pagination: [],
        campaignPagination: [],
        campaignShow: {},
        show: {},
        temp: {
            temp_id: null,
            isEditing: false,
        },
    },
    getters: {
        lists: function (state) {
            return state.lists;
        },
        pagination: function (state) {
            return state.pagination;
        },
        page: function (state) {
            return state.page;
        },
        campaigns: function (state) {
            return state.campaigns;
        },
        campaignCustomers: function (state) {
            return state.campaignCustomers;
        },
        campaignPagination: function (state) {
            return state.campaignPagination;
        },
        campaignPage: function (state) {
            return state.campaignPage;
        },
        campaignShow: function (state) {
            return state.campaignShow;
        },
        temp: function (state) {
            return state.temp;
        },
    },
    actions: {
        lists: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = "admin/subscriber";
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url).then((res) => {
                    if (
                        typeof payload.vuex === "undefined" ||
                        payload.vuex === true
                    ) {
                        context.commit("lists", res.data.data);
                        context.commit("page", res.data.meta);
                        context.commit("pagination", res.data);
                    }
                    resolve(res);
                })
                .catch((err) => {
                    reject(err);
                });
            });
        },
        destroy: function (context, payload) {
            return new Promise((resolve, reject) => {
                axios
                    .delete(`admin/subscriber/${payload.id}`)
                    .then((res) => {
                        context
                            .dispatch("lists", payload.search)
                            .then()
                            .catch();
                        resolve(res);
                    })
                    .catch((err) => {
                        reject(err);
                    });
            });
        },
        export: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = 'admin/subscriber/export';
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url, {responseType: 'blob'}).then((res) => {
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },

        sendEmail: function (context, payload) {
            return new Promise((resolve, reject) => {
                let method = axios.post;
                let url = '/admin/subscriber/send-email';
                method(url, payload.form).then(res => {
                    context.dispatch('lists', payload.search).then().catch();
                    context.commit('reset');
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        campaignLists: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = "admin/message-campaign";
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url).then((res) => {
                    context.commit("campaigns", res.data.data);
                    context.commit("campaignPage", res.data.meta);
                    context.commit("campaignPagination", res.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        campaignCustomers: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = "admin/message-campaign/customers";
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url).then((res) => {
                    context.commit("campaignCustomers", res.data.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        campaignSave: function (context, payload) {
            return new Promise((resolve, reject) => {
                axios.post("/admin/message-campaign", payload.form, {
                    headers: {
                        "Content-Type": "multipart/form-data",
                    },
                }).then((res) => {
                    context.dispatch("campaignLists", payload.search).then().catch();
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        campaignShow: function (context, payload) {
            return new Promise((resolve, reject) => {
                axios.get(`admin/message-campaign/show/${payload}`).then((res) => {
                    context.commit("campaignShow", res.data.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        reset: function (context) {
            context.commit("reset");
        },
    },
    mutations: {
        lists: function (state, payload) {
            state.lists = payload;
        },
        pagination: function (state, payload) {
            state.pagination = payload;
        },
        campaigns: function (state, payload) {
            state.campaigns = payload;
        },
        campaignCustomers: function (state, payload) {
            state.campaignCustomers = payload;
        },
        campaignPagination: function (state, payload) {
            state.campaignPagination = payload;
        },
        campaignPage: function (state, payload) {
            if (typeof payload !== "undefined" && payload !== null) {
                state.campaignPage = {
                    from: payload.from,
                    to: payload.to,
                    total: payload.total,
                };
            }
        },
        campaignShow: function (state, payload) {
            state.campaignShow = payload;
        },
        page: function (state, payload) {
            if (typeof payload !== "undefined" && payload !== null) {
                state.page = {
                    from: payload.from,
                    to: payload.to,
                    total: payload.total,
                };
            }
        },
        temp: function (state, payload) {
            state.temp.temp_id = payload;
            state.temp.isEditing = true;
        },
        reset: function (state) {
            state.temp.temp_id = null;
            state.temp.isEditing = false;
        },
    },
};
