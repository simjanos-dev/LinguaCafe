import axios from 'axios'
import ApiCallService from '@services/ApiCallService'

import type { ApiCallResult } from '@lctypes/apicall/ApiCallResult'
import type { LaravelResource } from '@lctypes/apicall/LaravelResource'
import type { VocabularyExportField } from '@lctypes/vocabulary/VocabularyExportField'
import type { VocabularyFilters } from '@lctypes/vocabulary/VocabularyFilters'
import type {
    VocabularyItem,
    VocabularyItemUpdatePayload,
} from '@lctypes/vocabulary/VocabularyItem'
import type { VocabularySearchBook } from '@lctypes/vocabulary/VocabularySearchBook'
import type { VocabularySearchItem } from '@lctypes/vocabulary/VocabularySearchItem'
import type { VocabularySearchResult } from '@lctypes/vocabulary/VocabularySearchResult'

export default class VocabularyService {
    apiCallService: ApiCallService

    constructor() {
        this.apiCallService = new ApiCallService()
    }

    // returns a books and chapters list for vocabulary page filters
    async getBooks(): Promise<ApiCallResult<VocabularySearchBook[]>> {
        try {
            const response = await axios<LaravelResource<VocabularySearchBook[]>>({
                method: 'GET',
                url: '/api/vocabulary/books',
            })

            return {
                ok: true,
                data: response.data.data,
                status: response.status,
            }
        } catch (error: any) {
            return {
                ok: false,
                error: error ?? null,
                errorMessages: this.apiCallService.getErrorMessages(error),
                status: error?.response?.status ?? null,
            }
        }
    }

    async getVocabulary(
        filters: VocabularyFilters,
        page: number,
        itemsPerPage: number
    ): Promise<ApiCallResult<VocabularySearchResult>> {
        try {
            const response = await axios<LaravelResource<VocabularySearchResult>>({
                method: 'POST',
                url: '/api/vocabulary/search',
                data: {
                    ...filters,
                    page,
                    itemsPerPage,
                },
            })

            return {
                ok: true,
                data: response.data.data,
                status: response.status,
            }
        } catch (error: any) {
            return {
                ok: false,
                error: error ?? null,
                errorMessages: this.apiCallService.getErrorMessages(error),
                status: error?.response?.status ?? null,
            }
        }
    }

    // returns the content of the csv file
    async exportVocabulary(
        filters: VocabularyFilters,
        fields: VocabularyExportField[]
    ): Promise<ApiCallResult<string>> {
        try {
            const response = await axios<string>({
                method: 'POST',
                url: '/api/vocabulary/export',
                data: {
                    ...filters,
                    fields,
                },
            })

            return {
                ok: true,
                data: response.data,
                status: response.status,
            }
        } catch (error: any) {
            return {
                ok: false,
                error: error ?? null,
                errorMessages: this.apiCallService.getErrorMessages(error),
                status: error?.response?.status ?? null,
            }
        }
    }

    async getItem(
        type: VocabularySearchItem['type'],
        id: number
    ): Promise<ApiCallResult<VocabularyItem>> {
        try {
            const response = await axios<LaravelResource<VocabularyItem>>({
                method: 'GET',
                url: '/api/vocabulary/' + type + 's/' + id,
            })

            return {
                ok: true,
                data: response.data.data,
                status: response.status,
            }
        } catch (error: any) {
            return {
                ok: false,
                error: error ?? null,
                errorMessages: this.apiCallService.getErrorMessages(error),
                status: error?.response?.status ?? null,
            }
        }
    }

    async updateItem(
        type: VocabularySearchItem['type'],
        id: number,
        data: VocabularyItemUpdatePayload
    ): Promise<ApiCallResult<null>> {
        try {
            const response = await axios({
                method: 'POST',
                url: '/api/vocabulary/' + type + 's/' + id,
                data,
            })

            return {
                ok: true,
                data: null,
                status: response.status,
            }
        } catch (error: any) {
            return {
                ok: false,
                error: error ?? null,
                errorMessages: this.apiCallService.getErrorMessages(error),
                status: error?.response?.status ?? null,
            }
        }
    }
}
