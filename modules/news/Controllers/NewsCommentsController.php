<?php

namespace Modules\News\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\IdentityService;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use Modules\News\Domain\NewsComment;
use Modules\News\Infrastructure\NewsCommentRepository;
use Psr\Log\LoggerInterface;

/** Explicit CI4 endpoints for listing, creating and moderating news comments. */
final class NewsCommentsController extends Controller
{
    private NewsCommentRepository $comments;
    private IdentityService $identity;
    private SmartyRenderer $renderer;
    private ThemePageRenderer $theme;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->comments = module_service('news', 'comments');
        $this->identity = service('identity');
        $this->renderer = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
    }

    public function index(int $articleId): string
    {
        $this->requireCommentsEnabled($articleId);

        $content = $this->renderPage($articleId);

        return $this->request->isAJAX()
            ? $content
            : $this->theme->render(
                $content,
                (string) lang('News.commentsTitle'),
                $this->request->getLocale(),
            );
    }

    public function create(int $articleId): ResponseInterface|string
    {
        $this->requireCommentsEnabled($articleId);
        $input = ['content' => trim((string) $this->request->getPost('content'))];
        if (!$this->validateData($input, ['content' => 'required|max_length[255]'])) {
            if ($this->request->isAJAX()) {
                $body = $this->renderError($this->validator->getErrors());
            } else {
                $body = $this->theme->render(
                    $this->renderPage($articleId, $this->validator->getErrors(), $input['content']),
                    (string) lang('News.commentsTitle'),
                    $this->request->getLocale(),
                );
            }

            return $this->response->setStatusCode(422)->setBody($body);
        }

        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401)->setBody((string) lang('News.authenticationRequired'));
        }

        $isStaff = service('authorization')->isGranted(Permission::fromString('news.post_comment_as_staff'));
        $comment = $this->comments->create(
            $articleId,
            $principal->accountId,
            $principal->nickname,
            $input['content'],
            $isStaff,
        );
        if ($comment === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(201)->setBody($this->renderComment($comment));
        }

        return $this->response->redirect(site_url('news/comments/get/' . $articleId));
    }

    public function delete(int $commentId): ResponseInterface
    {
        $input = ['confirm' => $this->request->getPost('confirm')];
        if (!$this->validateData($input, ['confirm' => 'required|in_list[delete]'])) {
            return $this->response->setStatusCode(422)->setBody($this->renderError($this->validator->getErrors()));
        }

        if (!$this->comments->delete($commentId)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->setStatusCode(204);
    }

    /** @param array<string, string> $errors */
    private function renderPage(int $articleId, array $errors = [], string $content = ''): string
    {
        $principal = $this->identity->current();
        $canAdd = $principal !== null
            && service('authorization')->isGranted(Permission::fromString('news.add_comment'));
        $canRemove = $principal !== null
            && service('authorization')->isGranted(Permission::fromString('news.remove_comment'));
        $comments = array_map($this->presentComment(...), $this->comments->forArticle($articleId));

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'comments.tpl', [
            'comments' => $comments,
            'hasComments' => $comments !== [],
            'canAdd' => $canAdd,
            'canRemove' => $canRemove,
            'loginUrl' => site_url('login'),
            'postUrl' => site_url('news/comments/add/' . $articleId),
            'content' => $content,
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    private function requireCommentsEnabled(int $articleId): void
    {
        if (!$this->comments->commentsEnabled($articleId)) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    private function renderComment(NewsComment $comment): string
    {
        $principal = $this->identity->current();
        $canRemove = $principal !== null
            && service('authorization')->isGranted(Permission::fromString('news.remove_comment'));

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'comment.tpl', [
            'comment' => $this->presentComment($comment),
            'canRemove' => $canRemove,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /** @param array<string, string> $errors */
    private function renderError(array $errors): string
    {
        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'comment_error.tpl',
            ['errors' => $errors],
        );
    }

    /**
     * @return array{
     *     id: int,
     *     author: string,
     *     createdAt: string,
     *     createdAtIso: string,
     *     content: string,
     *     isStaff: bool,
     *     deleteUrl: string
     * }
     */
    private function presentComment(NewsComment $comment): array
    {
        return [
            'id' => $comment->id,
            'author' => $comment->author,
            'createdAt' => gmdate('Y-m-d H:i', $comment->createdAt),
            'createdAtIso' => gmdate('c', $comment->createdAt),
            'content' => $comment->content,
            'isStaff' => $comment->isStaff,
            'deleteUrl' => site_url('news/comments/delete/' . $comment->id),
        ];
    }
}
