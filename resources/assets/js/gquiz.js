import { defineAsyncComponent } from 'vue';

export function registerQuiz(app) {

    // quiz
    app.component('quiz-list', defineAsyncComponent(() => import('./components/quiz/List.vue')));
    app.component('create-question', defineAsyncComponent(() => import('./components/quiz/question/Create.vue')));
    app.component('edit-question', defineAsyncComponent(() => import('./components/quiz/question/Edit.vue')));
    app.component('create-participant', defineAsyncComponent(() => import('./components/quiz/participant/Create.vue')));
    app.component('quiztest-list', defineAsyncComponent(() => import('./components/quiz/student/List.vue')));
    app.component('quiz-question', defineAsyncComponent(() => import('./components/quiz/student/Create.vue')));
    app.component('test-review', defineAsyncComponent(() => import('./components/quiz/student/Show.vue')));
    app.component('quiz-tab', defineAsyncComponent(() => import('./components/quiz/teacher/QuizTab.vue')));
    app.component('test-details', defineAsyncComponent(() => import('./components/quiz/participant/Show.vue')));

    // chapter / test
    app.component('list-chapter', defineAsyncComponent(() => import('./components/test/chapter/List.vue')));
    app.component('add-chapter', defineAsyncComponent(() => import('./components/test/chapter/Create.vue')));
    app.component('show-chapter', defineAsyncComponent(() => import('./components/test/question/Show.vue')));
    app.component('show-subject', defineAsyncComponent(() => import('./components/test/chapter/Show.vue')));
    app.component('create-test-question', defineAsyncComponent(() => import('./components/test/question/Create.vue')));
    app.component('edit-test-question', defineAsyncComponent(() => import('./components/test/question/Edit.vue')));
    app.component('create-test-pattern', defineAsyncComponent(() => import('./components/test/pattern/Create.vue')));

    app.component('list-test', defineAsyncComponent(() => import('./components/test/test/List.vue')));
    app.component('show-test', defineAsyncComponent(() => import('./components/test/test/Show.vue')));
    app.component('import-question', defineAsyncComponent(() => import('./components/test/question/Import.vue')));

}