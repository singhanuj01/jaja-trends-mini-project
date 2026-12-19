import axios from 'axios'
import appService from '../../services/appService';


export const purchase = {
    namespaced: true,
    state: {
        lists: [],
        page: {},
        show: {},
        viewPayment: {},
        edit: {},
        supplierSummary: [],
        supplierLedger: [],
        goodsReturns: [],
        goodsReturnShow: {},
        pagination: [],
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
            return state.pagination
        },
        page: function (state) {
            return state.page;
        },
        show: function (state) {
            return state.show;
        },
        viewPayment: function (state) {
            return state.viewPayment;
        },
        edit: function (state) {
            return state.edit;
        },
        supplierSummary: function (state) {
            return state.supplierSummary;
        },
        supplierLedger: function (state) {
            return state.supplierLedger;
        },
        goodsReturns: function (state) {
            return state.goodsReturns;
        },
        goodsReturnShow: function (state) {
            return state.goodsReturnShow;
        },
        temp: function (state) {
            return state.temp;
        }
    },
    actions: {
        lists: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = 'admin/purchase';
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url).then((res) => {
                    if (typeof payload.vuex === "undefined" || payload.vuex === true) {
                        context.commit('lists', res.data.data);
                        context.commit('page', res.data.meta);
                        context.commit('pagination', res.data)
                    }
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                })
            })
        },
        save: function (context, payload) {
            return new Promise((resolve, reject) => {
                let method = axios.post;
                let url = 'admin/purchase';
                if (this.state['purchase'].temp.isEditing) {
                    method = axios.post;
                    url = `admin/purchase/update/${this.state['purchase'].temp.temp_id}`;
                }

                method(url, payload.form).then(res => {
                    context.dispatch('lists', {vuex: true}).then().catch();
                    context.commit('reset');
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            })
        },
        show: function (context, payload) {
            return new Promise((resolve, reject) => {
                axios.get(`admin/purchase/show/${payload}`).then((res) => {
                    context.commit('show', res.data.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                })
            })
        },
        edit: function (context, payload) {
            return new Promise((resolve, reject) => {
                axios.get(`admin/purchase/edit/${payload}`).then((res) => {
                    context.commit('edit', res.data.data);
                    context.commit('temp', payload);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                })
            })
        },
        destroy: function (context, payload) {
            return new Promise((resolve, reject) => {
                axios.delete(`admin/purchase/${payload.id}`).then((res) => {
                    context.dispatch("lists", payload.search).then().catch();
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        export: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = 'admin/purchase/export';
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
        download: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = 'admin/purchase/download-attachment/' + payload;
                axios.get(url, {responseType: 'blob'}).then((res) => {
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        payment: function (context, payload) {
            context.commit("temp", payload);
        },
        addPayment: function (context, payload) {
            return new Promise((resolve, reject) => {
                let method = axios.post;
                let url = `admin/purchase/payment/${this.state['purchase'].temp.temp_id}`;

                method(url, payload.form).then(res => {
                    context.dispatch('lists', {vuex: true}).then().catch();
                    context.commit('reset');
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            })
        },
        viewPayment: function (context, payload) {
            return new Promise((resolve, reject) => {
                axios.get(`admin/purchase/payment/${this.state['purchase'].temp.temp_id}`).then((res) => {
                    context.commit('viewPayment', res.data.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                })
            })
        },
        paymentDestroy: function (context, payload) {
            return new Promise((resolve, reject) => {
                axios.delete(`admin/purchase/payment/${payload.purchase_id}/${payload.id}`).then((res) => {
                    context.dispatch("lists", payload.search).then().catch();
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        paymentDownload: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = 'admin/purchase/payment/download-attachment/' + payload;
                axios.get(url, {responseType: 'blob'}).then((res) => {
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        supplierSummary: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = 'admin/purchase/supplier-summary';
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url).then((res) => {
                    context.commit('supplierSummary', res.data.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        supplierLedger: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = 'admin/purchase/supplier-ledger';
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url).then((res) => {
                    context.commit('supplierLedger', res.data.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        supplierPayment: function (context, payload) {
            return axios.post('admin/purchase/supplier-payment', payload);
        },
        goodsReturnLists: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = 'admin/purchase/goods-return';
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url).then((res) => {
                    context.commit('goodsReturns', res.data.data);
                    context.commit('page', res.data.meta);
                    context.commit('pagination', res.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        goodsReturnSave: function (context, payload) {
            return axios.post('admin/purchase/goods-return', payload);
        },
        goodsReturnShow: function (context, payload) {
            return new Promise((resolve, reject) => {
                axios.get(`admin/purchase/goods-return/show/${payload}`).then((res) => {
                    context.commit('goodsReturnShow', res.data.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        goodsReturnUpdate: function (context, payload) {
            return axios.post(`admin/purchase/goods-return/update/${payload.id}`, payload.form);
        },
        goodsReturnCost: function (context, payload) {
            let url = 'admin/purchase/goods-return-cost';
            if (payload) {
                url = url + appService.requestHandler(payload);
            }
            return axios.get(url);
        },
        productVariations: function (context, payload) {
            return axios.get(`admin/purchase/product-variations/${payload}`);
        },
        reset: function (context) {
            context.commit('reset');
        },
    },
    mutations: {
        lists: function (state, payload) {
            state.lists = payload
        },
        pagination: function (state, payload) {
            state.pagination = payload
        },
        page: function (state, payload) {
            if (typeof payload !== "undefined" && payload !== null) {
                state.page = {
                    from: payload.from,
                    to: payload.to,
                    total: payload.total
                }
            }
        },
        show: function (state, payload) {
            state.show = payload;
        },
        viewPayment: function (state, payload) {
            state.viewPayment = payload;
        },
        edit: function (state, payload) {
            state.edit = payload;
        },
        supplierSummary: function (state, payload) {
            state.supplierSummary = payload;
        },
        supplierLedger: function (state, payload) {
            state.supplierLedger = payload;
        },
        goodsReturns: function (state, payload) {
            state.goodsReturns = payload;
        },
        goodsReturnShow: function (state, payload) {
            state.goodsReturnShow = payload;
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
}
