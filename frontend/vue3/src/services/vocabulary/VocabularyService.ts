import axios from 'axios'
import ApiCallService from '@services/ApiCallService'

import type { ApiCallResult } from '@lctypes/apicall/ApiCallResult'
import type { LaravelResource } from '@lctypes/apicall/LaravelResource'
import type { Stage } from '@lctypes/InteractiveText/Stage'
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
        text: null | string,
        book: null | number,
        chapter: null | number,
        stage: null | Stage,
        translation: null | 'not empty',
        phrases: null | 'only words' | 'only phrases',
        orderBy: null | 'words' | '-words' | 'reading' | '-reading' | 'stage' | '-stage',
        page: number,
        itemsPerPage: number
    ): Promise<ApiCallResult<VocabularySearchResult>> {
        try {
            const response = await axios<LaravelResource<VocabularySearchResult>>({
                method: 'POST',
                url: '/api/vocabulary/search',
                data: {
                    text,
                    book,
                    chapter,
                    stage,
                    translation,
                    phrases,
                    orderBy,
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
